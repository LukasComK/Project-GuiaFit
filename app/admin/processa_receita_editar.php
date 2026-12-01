<?php
// --- PROCESSAR EDIÇÃO DE RECEITA (ADMIN) ---
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: receitas.php");
    exit();
}

$id = (int) $_POST['id'];
$titulo = trim($_POST['titulo'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$ingredientes = trim($_POST['ingredientes'] ?? '');
$modo_preparo = trim($_POST['modo_preparo'] ?? '');
$preferencias = isset($_POST['preferencias']) && is_array($_POST['preferencias']) ? $_POST['preferencias'] : [];
$preferencias_string = implode(',', $preferencias);
if (strlen($preferencias_string) > 255) {
    $preferencias_string = substr($preferencias_string, 0, 255);
}

if ($titulo === '' || $ingredientes === '' || $modo_preparo === '') {
    header("Location: receita_editar.php?id={$id}&erro=vazio");
    exit();
}

// Verifica se as colunas preferencias, status e motivo_recusa existem
$tem_pref = false;
$tem_status = false;
$tem_motivo = false;
try {
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'preferencias'");
    $stmt_check->execute();
    $tem_pref = (bool) $stmt_check->fetchColumn();
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_check->execute();
    $tem_status = (bool) $stmt_check->fetchColumn();
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'motivo_recusa'");
    $stmt_check->execute();
    $tem_motivo = (bool) $stmt_check->fetchColumn();
} catch (Exception $e) {
    $tem_pref = false; $tem_status = false; $tem_motivo = false;
}

// Monta o UPDATE dinamicamente
$sets = ['titulo=?', 'descricao=?', 'ingredientes=?', 'modo_preparo=?'];
$params = [$titulo, $descricao, $ingredientes, $modo_preparo];

if ($tem_pref) {
    $sets[] = 'preferencias=?';
    $params[] = $preferencias_string;
}
if ($tem_status) {
    $status = in_array($_POST['status'] ?? '', ['analisando', 'publicado', 'recusado'], true) ? $_POST['status'] : 'analisando';
    $sets[] = 'status=?';
    $params[] = $status;

    // Se publicada, limpa o motivo; senão salva o motivo informado
    if ($tem_motivo) {
        if ($status === 'recusado') {
            $sets[] = 'motivo_recusa=?';
            $params[] = trim($_POST['motivo_recusa'] ?? '');
        } else {
            $sets[] = 'motivo_recusa=?';
            $params[] = null;
        }
    }
}

$params[] = $id;
$sql = "UPDATE receitas SET " . implode(', ', $sets) . " WHERE id=?";

if ($conn->prepare($sql)->execute($params)) {
    header("Location: receitas.php?msg=editada");
    exit();
} else {
    header("Location: receita_editar.php?id={$id}&erro=banco");
    exit();
}
