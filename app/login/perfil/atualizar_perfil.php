<?php
session_start();
require_once '../../config/config.php';
require_once '../processa_upload_foto.php';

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

    // --- LÓGICA PARA REMOVER FOTO DE PERFIL ---
    if (isset($_POST['remover_foto'])) {
        // Busca o caminho atual da foto para excluir o arquivo
        $sql_busca = "SELECT foto_perfil FROM usuarios WHERE id = ?";
        $stmt_busca = $conn->prepare($sql_busca);
        $stmt_busca->execute([$usuario_id]);
        $foto_atual = $stmt_busca->fetchColumn();

        if ($foto_atual) {
            $caminho_arquivo = dirname(__DIR__, 2) . '/' . $foto_atual;
            if (file_exists($caminho_arquivo)) {
                unlink($caminho_arquivo);
            }
        }

        // Atualiza o banco para NULL
        $sql = "UPDATE usuarios SET foto_perfil = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$usuario_id]);

        // Atualiza a sessão para refletir a remoção
        $_SESSION['usuario_foto'] = null;

        $type = 'sucesso';
        $title = urlencode('Foto Removida!');
        $desc = urlencode('Sua foto de perfil foi removida com sucesso.');
        $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }

    // --- LÓGICA PARA ATUALIZAR FOTO DE PERFIL ---
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Processa o upload da nova foto
        $resultado_upload = processarUploadFotoPerfil($_FILES['foto_perfil'], $usuario_id);
        
        if ($resultado_upload['sucesso']) {
            // Busca a foto antiga para excluir o arquivo
            $sql_busca_antiga = "SELECT foto_perfil FROM usuarios WHERE id = ?";
            $stmt_busca_antiga = $conn->prepare($sql_busca_antiga);
            $stmt_busca_antiga->execute([$usuario_id]);
            $foto_antiga = $stmt_busca_antiga->fetchColumn();

            // Atualiza o banco com o novo caminho
            $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$resultado_upload['caminho'], $usuario_id]);

            // Exclui o arquivo antigo se existir
            if ($foto_antiga) {
                $caminho_antigo = dirname(__DIR__, 2) . '/' . $foto_antiga;
                if (file_exists($caminho_antigo)) {
                    unlink($caminho_antigo);
                }
            }

            // Atualiza a sessão com a nova foto
            $_SESSION['usuario_foto'] = $resultado_upload['caminho'];

            $type = 'sucesso';
            $title = urlencode('Foto Atualizada!');
            $desc = urlencode('Sua foto de perfil foi atualizada com sucesso.');
            $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
            header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
            exit();
        } else {
            $type = 'erro';
            $title = urlencode('Erro no Upload');
            $desc = urlencode($resultado_upload['erro']);
            $return_url = urlencode($base_url . '/app/perfil/perfil.php');
            header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
            exit();
        }
    }

    // --- LÓGICA PARA ATUALIZAR PREFERÊNCIAS ---
    if (isset($_POST['update_preferences'])) {
        // Pega o array de preferências do formulário. Se nenhum for enviado, cria um array vazio.
        $preferencias = isset($_POST['preferencias']) ? $_POST['preferencias'] : [];
        
        // Verifica se o array está vazio
        if (empty($preferencias)) {
            $preferencias_string = 'Sem preferencias';
        } else {
            $preferencias_string = implode(',', $preferencias);
        }

        $sql = "UPDATE usuarios SET preferencias = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$preferencias_string, $usuario_id])) {
            // Redirecionamento para a página de status
            $type = 'sucesso';
            $title = urlencode('Preferências Salvas!');
            $desc = urlencode('Suas preferências alimentares foram atualizadas com sucesso.');
            // O botão "Voltar" na página de status levará de volta para o perfil
            $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
            header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        } else {
            header("Location: perfil.php?erro=db_error");
        }
        exit();
    }

    // --- LÓGICA PARA ATUALIZAR EMAIL OU SENHA ---
    // Esta parte só é executada se a atualização não for de preferências
    
    // Verifica se a senha atual foi enviada (necessária para ambas as operações)
    if (empty($_POST['senha_atual'])) {
        // Redireciona com erro se a senha atual estiver faltando
        $type = 'erro';
        $title = urlencode('Campo Obrigatório');
        $desc = urlencode('Você precisa fornecer sua senha atual para fazer qualquer alteração.');
        $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }
    
    $senha_atual = $_POST['senha_atual'];

    // Verificação da senha atual
    $sql_check = "SELECT senha FROM usuarios WHERE id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->execute([$usuario_id]);
    $usuario = $stmt_check->fetch();

    if (!$usuario || !password_verify($senha_atual, $usuario['senha'])) {
        $type = 'erro';
        $title = urlencode('Acesso Negado');
        $desc = urlencode('A senha atual informada está incorreta. Nenhuma alteração foi salva.');
        $return_url = urlencode($base_url . '/app/login/perfil/perfil.php');
        header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
        exit();
    }

    // ATUALIZAR EMAIL
    if (isset($_POST['update_email'])) {
        $novo_email = $_POST['novo_email'];
        if (!empty($novo_email) && filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
            $sql = "UPDATE usuarios SET email = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$novo_email, $usuario_id])) {
                session_unset();
                session_destroy();
                $type = 'sucesso';
                $title = urlencode('Email Atualizado!');
                $desc = urlencode('Seu email foi alterado com sucesso. Por favor, faça login novamente.');
                $return_url = urlencode($base_url . '/app/login/login.php');
                header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
                exit();
            }
        }
    }

    // ATUALIZAR SENHA
    if (isset($_POST['update_password'])) {
        $nova_senha = $_POST['nova_senha'];
        if (strlen($nova_senha) >= 8 && strlen($nova_senha) <= 16) {
            $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET senha = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$senha_hash, $usuario_id])) {
                session_unset();
                session_destroy();
                $type = 'sucesso';
                $title = urlencode('Senha Alterada!');
                $desc = urlencode('Sua senha foi alterada com sucesso. Por favor, faça login novamente.');
                $return_url = urlencode($base_url . '/app/login/login.php');
                header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
                exit();
            }
        }
    }
    
    // Se nada foi alterado (ex: clicou em salvar email sem digitar um novo), volta para o perfil
    header("Location: perfil.php");
    exit();
}