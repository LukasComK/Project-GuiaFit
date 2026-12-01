<?php
session_start();
$root = dirname(__DIR__, 2);
require_once $root . '/app/config/config.php';
require_once $root . '/app/config/validar_links.php';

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

// 1. Validações de segurança
if (!isset($_SESSION['logado'])) {
    // Apenas utilizadores autenticados podem comentar
    exit('Acesso não autorizado.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['receita_id']) || empty(trim($_POST['comentario']))) {
    // Se os dados estiverem em falta, redireciona de volta
    if (isset($_POST['receita_id'])) {
        header("Location: exibir_receita.php?id=" . $_POST['receita_id']);
    } else {
        header("Location: " . $base_url . "/index.php");
    }
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$receita_id = filter_var($_POST['receita_id'], FILTER_VALIDATE_INT);
$comentario = trim($_POST['comentario']);

if ($receita_id === false) {
    exit('ID de receita inválido.');
}

// --- SEGURANÇA: BLOQUEAR LINKS EXTERNOS NOS COMENTÁRIOS ---
if (contemLinkExterno($comentario)) {
    $type = 'erro';
    $title = urlencode('Link Não Permitido');
    $desc = urlencode('Não é permitido publicar links externos nos comentários.');
    $return_url = urlencode($base_url . '/app/receitas/exibir_receita.php?id=' . $receita_id);
    header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
    exit();
}

// 2. Insere o comentário na base de dados
try {
    $sql = "INSERT INTO comentarios (receita_id, usuario_id, comentario) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$receita_id, $usuario_id, $comentario]);
} catch (PDOException $e) {
    // Em caso de erro, pode guardar o erro num log ou mostrar uma mensagem genérica
}

// 3. Redireciona o utilizador de volta para a página da receita
header("Location: exibir_receita.php?id=" . $receita_id);
exit();