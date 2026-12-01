<?php
session_start();

// --- CORREÇÃO DE CAMINHO ---
$root = dirname(__DIR__, 3);
require_once $root . '/app/config/config.php';
require_once $root . '/app/config/validar_links.php';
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

// Proteção: Garante que apenas nutricionistas autenticados possam enviar dados
if (!isset($_SESSION['logado']) || $_SESSION['usuario_tipo'] !== 'nutricionista') {
    exit('Acesso não autorizado.');
}

// Verifica se a conexão com o banco está disponível (evita TypeError/500)
if (!isset($conn) || !($conn instanceof PDO)) {
    $base_erro = isset($base_url) ? $base_url : '';
    header("Location: {$base_erro}/app/status/status.php?type=erro&title=" . urlencode('Erro no Servidor') . "&desc=" . urlencode('Não foi possível conectar ao banco de dados. Tente novamente em instantes.'));
    exit();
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
    $usuario_id = $_SESSION['usuario_id'];
    $titulo = trim($_POST['titulo']);
    $descricao = trim($_POST['descricao']);
    $ingredientes = trim($_POST['ingredientes']);
    $modo_preparo = trim($_POST['modo_preparo']);
    $preferencias = isset($_POST['preferencias']) ? $_POST['preferencias'] : [];
    $preferencias_string = implode(',', $preferencias);
    if (strlen($preferencias_string) > 255) {
        $preferencias_string = substr($preferencias_string, 0, 255);
    }
    $imagem_path = '';

    // --- SEGURANÇA: BLOQUEAR LINKS EXTERNOS NA RECEITA ---
    $campos_receita = [$titulo, $descricao, $ingredientes, $modo_preparo];
    foreach ($campos_receita as $campo) {
        if (contemLinkExterno($campo)) {
            $type = 'erro';
            $title = urlencode('Link Não Permitido');
            $desc = urlencode('Não é permitido publicar links externos na receita.');
            $return_url = urlencode($base_url . '/app/receitas/nutricionista/adicionar_receita.php');
            header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
            exit();
        }
    }

    // --- LÓGICA DE UPLOAD DA IMAGEM ATUALIZADA ---
    $imagem_path = '';

    if (isset($_FILES['imagem'])) {
        $erro_upload = $_FILES['imagem']['error'] ?? UPLOAD_ERR_NO_FILE;

        // Foto é OPCIONAL: se nenhum arquivo foi enviado, segue sem imagem
        if ($erro_upload === UPLOAD_ERR_NO_FILE) {
            // nenhuma imagem — publica normalmente sem foto
            $imagem_path = '';
        } elseif ($erro_upload !== UPLOAD_ERR_OK) {
            $erro = 'upload_falhou';
            if ($erro_upload === UPLOAD_ERR_INI_SIZE || $erro_upload === UPLOAD_ERR_FORM_SIZE) {
                $erro = 'arquivo_grande';
            }
            header("Location: adicionar_receita.php?erro=" . $erro);
            exit();
        } else {
            $max_size = 25 * 1024 * 1024;
            if ($_FILES["imagem"]["size"] > $max_size) {
                header("Location: adicionar_receita.php?erro=arquivo_grande");
                exit();
            }

            // Valida o tipo REAL do conteúdo (helper centralizado: aceita
            // JPG/PNG/GIF/WEBP, como o frontend permite, com fallback robusto)
            $ext_final = validarImagemUpload($_FILES['imagem']);
            if ($ext_final === null) {
                header("Location: adicionar_receita.php?erro=tipo_invalido");
                exit();
            }

            $target_dir = $root . "/app/assets/foto_receitas/";
            // Garante que a pasta de destino existe (cria se necessário)
            if (!is_dir($target_dir)) {
                @mkdir($target_dir, 0755, true);
            }
            $unique_file_name = uniqid('receita_', true) . '.' . $ext_final;
            $target_file = $target_dir . $unique_file_name;

            if (move_uploaded_file($_FILES["imagem"]["tmp_name"], $target_file)) {
                $imagem_path = "app/assets/foto_receitas/" . $unique_file_name;
            } else {
                header("Location: adicionar_receita.php?erro=upload_falhou");
                exit();
            }
        }
    }

    // --- LÓGICA DE INSERÇÃO NA BASE DE DADOS ---
    if (!empty($titulo) && !empty($ingredientes) && !empty($modo_preparo)) {
        $temPreferencias = tabelaTemColuna($conn, 'receitas', 'preferencias');
        $temStatus = tabelaTemColuna($conn, 'receitas', 'status');

// Se a coluna 'status' não existir, tenta criá-la com DEFAULT correto
// ('analisando'), para que toda receita nova entre em análise — nunca
// publicada automaticamente. (Antes, sem a coluna no INSERT, o DEFAULT
// antigo 'publicado' publicava a receita sem passar pela moderação.)
if (!$temStatus) {
    try {
        $conn->exec("ALTER TABLE receitas ADD COLUMN status ENUM('analisando','publicado','recusado') NOT NULL DEFAULT 'analisando'");
        $temStatus = true;
    } catch (Throwable $e) {
        // Sem permissão de ALTER (raro em hosts free) — tenta inserir sem a coluna
        $temStatus = false;
    }
}

        // Monta colunas e placeholders dinamicamente (defensivo: funciona com/sem as colunas)
        $colunas = ['usuario_id', 'titulo', 'descricao', 'ingredientes', 'modo_preparo', 'imagem'];
        $placeholders = ['?', '?', '?', '?', '?', '?'];
        $params = [$usuario_id, $titulo, $descricao, $ingredientes, $modo_preparo, $imagem_path];

        if ($temPreferencias) {
            $colunas[] = 'preferencias';
            $placeholders[] = '?';
            $params[] = $preferencias_string;
        }
        if ($temStatus) {
            $colunas[] = 'status';
            $placeholders[] = '?';
            $params[] = 'analisando'; // toda nova receita começa em análise
        }

        $sql = "INSERT INTO receitas (" . implode(', ', $colunas) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);

            $type = 'sucesso';
            $title = urlencode('Receita Enviada para Análise!');
            $desc = urlencode('A sua receita foi enviada para aprovação da administração. Você será notificado assim que ela for publicada.');
            $return_url = urlencode($base_url . '/app/receitas/nutricionista/minhas_receitas.php');
            header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
            exit();

        } catch (PDOException $e) {
            $type = 'erro';
            $title = urlencode('Erro na Base de Dados');
            $desc = urlencode('Não foi possível salvar a sua receita. Tente novamente.');
            $return_url = urlencode($base_url . '/app/receitas/nutricionista/adicionar_receita.php');
            header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
            exit();
        }
    } else {
        header("Location: adicionar_receita.php?erro=campos_vazios");
        exit();
    }
}