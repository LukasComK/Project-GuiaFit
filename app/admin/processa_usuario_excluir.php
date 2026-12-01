<?php
// --- PROCESSAR EXCLUSÃO DE USUÁRIO (ADMIN) ---
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: usuarios.php");
    exit();
}

$id = (int) $_POST['id'];

// Não permite excluir a si mesmo
if ($id === (int) $_SESSION['usuario_id']) {
    header("Location: usuarios.php?msg=nao_self");
    exit();
}

$conn->beginTransaction();
try {
    // Exclui comentários do usuário
    $conn->prepare("DELETE FROM comentarios WHERE usuario_id = ?")->execute([$id]);
    // Exclui avaliações do usuário
    $conn->prepare("DELETE FROM avaliacoes WHERE usuario_id = ?")->execute([$id]);
    // Exclui as receitas do usuário (e seus comentários)
    $ids_receitas = $conn->prepare("SELECT id FROM receitas WHERE usuario_id = ?");
    $ids_receitas->execute([$id]);
    while ($receita = $ids_receitas->fetch(PDO::FETCH_COLUMN)) {
        $conn->prepare("DELETE FROM comentarios WHERE receita_id = ?")->execute([$receita]);
        $conn->prepare("DELETE FROM avaliacoes WHERE receita_id = ?")->execute([$receita]);
        $conn->prepare("DELETE FROM receitas WHERE id = ?")->execute([$receita]);
    }

    // Exclui o usuário
    $conn->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);

    $conn->commit();
    header("Location: usuarios.php?msg=excluido");
    exit();
} catch (Exception $e) {
    $conn->rollBack();
    header("Location: usuarios.php?msg=erro");
    exit();
}
