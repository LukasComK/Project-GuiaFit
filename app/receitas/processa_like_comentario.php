<?php
session_start();
$root = dirname(__DIR__, 2);
require_once $root . '/app/config/config.php';

// Define a URL base
$serverName = $_SERVER['SERVER_NAME'] ?? '';
$serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
$isLocalEnvironment = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
    || in_array($serverAddr, ['127.0.0.1', '::1'], true);

if ($isLocalEnvironment) {
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . '/project_guia_fit';
} else {
    $base_url = "http://" . $_SERVER['HTTP_HOST'];
}

// Verifica se o usuário está logado
if (!isset($_SESSION['logado']) || !isset($_SESSION['usuario_id'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Você precisa estar logado para curtir.']);
    exit();
}

// Define o cabeçalho como JSON
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'erro' => 'Método inválido.']);
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$comentario_id = isset($_POST['comentario_id']) ? filter_var($_POST['comentario_id'], FILTER_VALIDATE_INT) : null;

if (!$comentario_id) {
    echo json_encode(['sucesso' => false, 'erro' => 'Comentário inválido.']);
    exit();
}

try {
    // Verifica se o comentário existe
    $sql_check = "SELECT id FROM comentarios WHERE id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->execute([$comentario_id]);
    if (!$stmt_check->fetch()) {
        echo json_encode(['sucesso' => false, 'erro' => 'Comentário não encontrado.']);
        exit();
    }

    // Verifica se o usuário já curtiu
    $sql_like = "SELECT id FROM comentario_likes WHERE comentario_id = ? AND usuario_id = ?";
    $stmt_like = $conn->prepare($sql_like);
    $stmt_like->execute([$comentario_id, $usuario_id]);
    $ja_curtiu = $stmt_like->fetch();

    if ($ja_curtiu) {
        // Remove o like
        $sql_remove = "DELETE FROM comentario_likes WHERE comentario_id = ? AND usuario_id = ?";
        $stmt_remove = $conn->prepare($sql_remove);
        $stmt_remove->execute([$comentario_id, $usuario_id]);
        $curtiu = false;
    } else {
        // Adiciona o like
        $sql_add = "INSERT INTO comentario_likes (comentario_id, usuario_id) VALUES (?, ?)";
        $stmt_add = $conn->prepare($sql_add);
        $stmt_add->execute([$comentario_id, $usuario_id]);
        $curtiu = true;
    }

    // Conta o total de likes
    $sql_count = "SELECT COUNT(*) FROM comentario_likes WHERE comentario_id = ?";
    $stmt_count = $conn->prepare($sql_count);
    $stmt_count->execute([$comentario_id]);
    $total_likes = $stmt_count->fetchColumn();

    echo json_encode([
        'sucesso' => true,
        'curtiu' => $curtiu,
        'total_likes' => (int)$total_likes
    ]);

} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor.']);
}