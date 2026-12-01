<?php
// --- PROCESSAR EXCLUSÃO DE RECEITA (ADMIN) ---
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: receitas.php");
    exit();
}

$id = (int) $_POST['id'];

$conn->beginTransaction();
try {
    // Remove comentários e avaliações da receita
    $conn->prepare("DELETE FROM comentarios WHERE receita_id = ?")->execute([$id]);
    $conn->prepare("DELETE FROM avaliacoes WHERE receita_id = ?")->execute([$id]);
    // Remove a receita
    $conn->prepare("DELETE FROM receitas WHERE id = ?")->execute([$id]);

    $conn->commit();
    header("Location: receitas.php?msg=excluida");
    exit();
} catch (Exception $e) {
    $conn->rollBack();
    header("Location: receitas.php?msg=erro");
    exit();
}
