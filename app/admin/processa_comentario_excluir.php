<?php
// --- PROCESSAR EXCLUSÃO DE COMENTÁRIO (ADMIN) ---
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: comentarios.php");
    exit();
}

$id = (int) $_POST['id'];

// Remove respostas filhas (comentario_pai_id) se existir a coluna, depois o próprio
try {
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM comentarios LIKE 'comentario_pai_id'");
    $stmt_check->execute();
    if ($stmt_check->fetchColumn()) {
        $conn->prepare("DELETE FROM comentarios WHERE comentario_pai_id = ?")->execute([$id]);
    }
} catch (Exception $e) {
    // ignora
}

$conn->prepare("DELETE FROM comentarios WHERE id = ?")->execute([$id]);

header("Location: comentarios.php?msg=excluido");
exit();
