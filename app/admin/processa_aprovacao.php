<?php
// --- PROCESSAR APROVAÇÃO/RECUSA DE RECEITA (ADMIN) ---
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !isset($_POST['acao'])) {
    header("Location: aprovacoes.php");
    exit();
}

$id = (int) $_POST['id'];
$acao = $_POST['acao'];

// Verifica se as colunas status e motivo_recusa existem
$tem_status = false;
$tem_motivo = false;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    $tem_status = (bool) $stmt_c->fetchColumn();
    $stmt_m = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'motivo_recusa'");
    $stmt_m->execute();
    $tem_motivo = (bool) $stmt_m->fetchColumn();
} catch (Exception $e) { }

if (!$tem_status) {
    header("Location: aprovacoes.php?msg=erro");
    exit();
}

if ($acao === 'aprovar') {
    $sql = "UPDATE receitas SET status = 'publicado'";
    if ($tem_motivo) {
        $sql .= ", motivo_recusa = NULL";
    }
    $sql .= " WHERE id = ?";
    $ok = $conn->prepare($sql)->execute([$id]);
    header("Location: aprovacoes.php?msg=" . ($ok ? 'aprovada' : 'erro') . "&filtro=analisando");
    exit();
}

if ($acao === 'recusar') {
    $motivo = trim($_POST['motivo'] ?? '');
    if ($motivo === '') {
        header("Location: aprovacoes.php?msg=erro");
        exit();
    }
    if ($tem_motivo) {
        $sql = "UPDATE receitas SET status = 'recusado', motivo_recusa = ? WHERE id = ?";
        $ok = $conn->prepare($sql)->execute([$motivo, $id]);
    } else {
        // Sem coluna de motivo, apenas marca como recusado
        $sql = "UPDATE receitas SET status = 'recusado' WHERE id = ?";
        $ok = $conn->prepare($sql)->execute([$id]);
    }
    header("Location: aprovacoes.php?msg=" . ($ok ? 'recusada' : 'erro') . "&filtro=analisando");
    exit();
}

header("Location: aprovacoes.php");
exit();