<?php
session_start();
require_once '../../config/config.php';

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

if (!isset($_SESSION['logado'])) {
    exit('Acesso não autorizado.');
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario_id = $_SESSION['usuario_id'];
    $senha_exclusao = $_POST['senha_exclusao'];

    // 1. Verificar a senha de confirmação
    $sql = "SELECT senha FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($senha_exclusao, $usuario['senha'])) {
        // --- ERRO: Senha incorreta ---
        $type = 'erro';
        $title = urlencode('Senha Incorreta');
        $desc = urlencode('A senha informada para exclusão está incorreta. Sua conta não foi excluída.');
        // Botão "Voltar" levará de volta para o perfil
        $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }

    // --- SUCESSO: Senha correta, proceder com a exclusão ---
    // Busca a foto de perfil para excluir o arquivo
    $sql_foto = "SELECT foto_perfil FROM usuarios WHERE id = ?";
    $stmt_foto = $conn->prepare($sql_foto);
    $stmt_foto->execute([$usuario_id]);
    $foto_perfil = $stmt_foto->fetchColumn();

    $sql_delete = "DELETE FROM usuarios WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    
    if ($stmt_delete->execute([$usuario_id])) {
        // Exclui o arquivo da foto de perfil se existir
        if ($foto_perfil) {
            $caminho_foto = dirname(__DIR__, 2) . '/' . $foto_perfil;
            if (file_exists($caminho_foto)) {
                unlink($caminho_foto);
            }
        }

        // 2. Executar o "logout"
        session_unset();
        session_destroy();

        // 3. Redirecionar para a página de status com mensagem de sucesso
        $type = 'sucesso';
        $title = urlencode('Conta Excluída');
        $desc = urlencode('Sua conta foi excluída com sucesso. Esperamos vê-lo novamente em breve.');
        // Botão "Voltar" levará para a página inicial
        $return_url = urlencode($base_url . '/index.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    } else {
        // Erro no banco de dados
        $type = 'erro';
        $title = urlencode('Erro no Servidor');
        $desc = urlencode('Ocorreu um erro ao tentar excluir sua conta. Por favor, tente novamente.');
        $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }
}