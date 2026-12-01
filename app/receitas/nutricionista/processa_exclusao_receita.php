<?php
session_start();
// --- CAMINHO ROBUSTO PARA OS FICHEIROS DE CONFIGURAÇÃO ---
$root = dirname(__DIR__, 3); // Sobe três níveis de diretório (de /nutricionista/ para a raiz do projeto)
require_once $root . '/app/config/config.php';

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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validação dos dados recebidos
    if (!isset($_POST['receita_id']) || !filter_var($_POST['receita_id'], FILTER_VALIDATE_INT) || empty($_POST['senha_confirmacao'])) {
        exit('Dados inválidos.');
    }

    $receita_id = $_POST['receita_id'];
    $nutricionista_id = $_SESSION['usuario_id'];
    $senha_confirmacao = $_POST['senha_confirmacao'];

    // 1. VERIFICAR A SENHA DO NUTRICIONISTA
    $sql_user = "SELECT senha FROM usuarios WHERE id = ?";
    $stmt_user = $conn->prepare($sql_user);
    $stmt_user->execute([$nutricionista_id]);
    $usuario = $stmt_user->fetch();

    if (!$usuario || !password_verify($senha_confirmacao, $usuario['senha'])) {
        // --- ERRO: Senha incorreta ---
        $type = 'erro';
        $title = urlencode('Senha Incorreta');
        $desc = urlencode('A senha informada está incorreta. A receita não foi excluída.');
        $return_url = urlencode($base_url . '/app/receitas/nutricionista/excluir_receita.php?id=' . $receita_id);
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }

    // --- SUCESSO: Senha correta, proceder com a exclusão ---
    
    // 2. BUSCAR O CAMINHO DA IMAGEM ANTES DE EXCLUIR
    $sql_img = "SELECT imagem FROM receitas WHERE id = ? AND usuario_id = ?";
    $stmt_img = $conn->prepare($sql_img);
    $stmt_img->execute([$receita_id, $nutricionista_id]);
    $imagem_path = $stmt_img->fetchColumn();

    // 3. EXCLUIR A RECEITA DA BASE DE DADOS
    $sql_delete = "DELETE FROM receitas WHERE id = ? AND usuario_id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    
    if ($stmt_delete->execute([$receita_id, $nutricionista_id])) {
        // 4. EXCLUIR O FICHEIRO DA IMAGEM DO SERVIDOR
        if ($imagem_path && file_exists($root . '/' . $imagem_path)) {
            unlink($root . '/' . $imagem_path);
        }

        // 5. REDIRECIONAR PARA A PÁGINA DE STATUS COM SUCESSO
        $type = 'sucesso';
        $title = urlencode('Receita Excluída!');
        $desc = urlencode('A receita foi excluída permanentemente da plataforma.');
        $return_url = urlencode($base_url . '/app/receitas/nutricionista/minhas_receitas.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    } else {
        // Erro na base de dados durante a exclusão
        $type = 'erro';
        $title = urlencode('Erro no Servidor');
        $desc = urlencode('Ocorreu um erro ao tentar excluir a receita. Por favor, tente novamente.');
        $return_url = urlencode($base_url . '/app/receitas/nutricionista/minhas_receitas.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }
}
?>
