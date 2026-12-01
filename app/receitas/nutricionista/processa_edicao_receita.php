<?php
session_start();
// --- CAMINHO ROBUSTO PARA OS FICHEIROS DE CONFIGURAÇÃO ---
$root = dirname(__DIR__, 3); // Sobe três níveis de diretório (de /nutricionista/ para a raiz do projeto)
require_once $root . '/app/config/config.php';
require_once $root . '/app/config/validar_imagem.php';

// Define a URL base para os redirecionamentos
$serverName = $_SERVER['SERVER_NAME'] ?? '';
$serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
$isLocalEnvironment = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
    || in_array($serverAddr, ['127.0.0.1', '::1'], true);

if ($isLocalEnvironment) {
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . '/project_guia_fit';
} else {
    $base_url = "http://" . $_SERVER['HTTP_HOST'];
}

// Proteção: Garante que apenas nutricionistas autenticados possam aceder
if (!isset($_SESSION['logado']) || $_SESSION['usuario_tipo'] !== 'nutricionista') {
    exit('Acesso não autorizado.');
}

function tabelaTemColuna(PDO $conn, string $tabela, string $coluna): bool
{
    // Apenas identificadores seguros (evita inyección via nome de tabla/coluna)
    if (!preg_match('/^[A-Za-z0-9_]+$/', $tabela) || !preg_match('/^[A-Za-z0-9_]+$/', $coluna)) {
        return false;
    }
    try {
        // information_schema funciona com prepared statements nativos.
        // (SHOW COLUMNS ... LIKE ? da erro 1064 quando EMULATE_PREPARES=false,
        //  que era o motivo de que preferencias/status nunca se salvassem)
        $stmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$tabela, $coluna]);
        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        // Fallback: si o host restringe information_schema, lista as colunas e busca
        try {
            $stmt = $conn->prepare("SHOW COLUMNS FROM `{$tabela}`");
            $stmt->execute();
            while ($fila = $stmt->fetch()) {
                if ((string) $fila['Field'] === $coluna) {
                    return true;
                }
            }
            return false;
        } catch (Throwable $e2) {
            return false;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validação dos dados recebidos
    if (!isset($_POST['receita_id']) || !filter_var($_POST['receita_id'], FILTER_VALIDATE_INT)) {
        exit('ID de receita inválido.');
    }

    $receita_id = $_POST['receita_id'];
    $nutricionista_id = $_SESSION['usuario_id'];
    $titulo = trim($_POST['titulo']);
    $descricao = trim($_POST['descricao']);
    $ingredientes = trim($_POST['ingredientes']);
    $modo_preparo = trim($_POST['modo_preparo']);
    $preferencias = isset($_POST['preferencias']) ? $_POST['preferencias'] : [];
    $preferencias_string = implode(',', $preferencias);
    if (strlen($preferencias_string) > 255) {
        $preferencias_string = substr($preferencias_string, 0, 255);
    }

    // --- LÓGICA DE UPLOAD DE NOVA IMAGEM (OPCIONAL) ---
    $imagem_path = null; // Inicia como nulo

    // Busca o caminho da imagem antiga para o caso de precisar de a excluir
    $sql_old_img = "SELECT imagem FROM receitas WHERE id = ? AND usuario_id = ?";
    $stmt_old_img = $conn->prepare($sql_old_img);
    $stmt_old_img->execute([$receita_id, $nutricionista_id]);
    $imagem_antiga = $stmt_old_img->fetchColumn();

    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === 0 && !empty($_FILES['imagem']['tmp_name'])) {
        // Validação de tamanho do ficheiro
        $max_size = 25 * 1024 * 1024; // 25MB
        if ($_FILES["imagem"]["size"] > $max_size) {
            header("Location: editar_receita.php?id={$receita_id}&erro=arquivo_grande");
            exit();
        }

        // Valida o tipo REAL do conteúdo (helper centralizado: aceita
        // JPG/PNG/GIF/WEBP, como o frontend permite, com fallback robusto)
        $ext_final = validarImagemUpload($_FILES['imagem']);
        if ($ext_final === null) {
            header("Location: editar_receita.php?id={$receita_id}&erro=tipo_invalido");
            exit();
        }

        $target_dir = $root . "/app/assets/foto_receitas/";
        $unique_file_name = uniqid('receita_', true) . '.' . $ext_final;
        $target_file = $target_dir . $unique_file_name;

        // Tenta mover o novo ficheiro
        if (move_uploaded_file($_FILES["imagem"]["tmp_name"], $target_file)) {
            // Se o upload for bem-sucedido, define o novo caminho
            $imagem_path = "app/assets/foto_receitas/" . $unique_file_name;
            // E apaga a imagem antiga, se existir
            if ($imagem_antiga && file_exists($root . '/' . $imagem_antiga)) {
                unlink($root . '/' . $imagem_antiga);
            }
        } else {
            header("Location: editar_receita.php?id={$receita_id}&erro=upload_falhou");
            exit();
        }
    } else {
        // Se nenhuma imagem nova foi enviada, mantém o caminho da imagem antiga
        $imagem_path = $imagem_antiga;
    }

    // --- LÓGICA DE ATUALIZAÇÃO NA BASE DE DADOS ---
    $temPreferencias = tabelaTemColuna($conn, 'receitas', 'preferencias');
    $temStatus = tabelaTemColuna($conn, 'receitas', 'status');

    // Monta o UPDATE dinamicamente. Quando o nutricionista edita, a receita
    // volta para 'analisando' (precisa ser aprovada novamente pelo admin).
    $sets = ['titulo = ?', 'descricao = ?', 'ingredientes = ?', 'modo_preparo = ?', 'imagem = ?'];
    $params = [$titulo, $descricao, $ingredientes, $modo_preparo, $imagem_path];

    if ($temPreferencias) {
        $sets[] = 'preferencias = ?';
        $params[] = $preferencias_string;
    }
    if ($temStatus) {
        $sets[] = 'status = ?';
        $params[] = 'analisando';
    }

    $params[] = $receita_id;
    $params[] = $nutricionista_id;
    $sql = "UPDATE receitas SET " . implode(', ', $sets) . " WHERE id = ? AND usuario_id = ?";
    
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        // Redireciona para a página de status com sucesso
        $type = 'sucesso';
        $title = urlencode('Receita Reenviada para Análise!');
        $desc = urlencode('As alterações foram guardadas. A receita voltou para análise da administração antes de ser publicada novamente.');
        $return_url = urlencode($base_url . '/app/receitas/nutricionista/minhas_receitas.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();

    } catch (PDOException $e) {
        // Trata erros de base de dados
        $type = 'erro';
        $title = urlencode('Erro na Base de Dados');
        $desc = urlencode('Não foi possível guardar as alterações. Tente novamente.');
        $return_url = urlencode($base_url . '/app/receitas/nutricionista/editar_receita.php?id=' . $receita_id);
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }
}
?>
