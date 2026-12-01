<?php
// --- PROCESSAR EDIÇÃO DE USUÁRIO (ADMIN) ---
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: usuarios.php");
    exit();
}

$id = (int) $_POST['id'];
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$tipo = ($_POST['tipo'] ?? 'comum') === 'nutricionista' ? 'nutricionista' : 'comum';
$crn = trim($_POST['crn'] ?? '');
$novo_admin = isset($_POST['admin']) ? 1 : 0;
$nova_senha = trim($_POST['nova_senha'] ?? '');

if ($nome === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: usuario_editar.php?id={$id}&erro=dados");
    exit();
}

// Busca o usuário alvo
$stmt = $conn->prepare("SELECT email, admin FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$alvo = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$alvo) {
    header("Location: usuarios.php");
    exit();
}

// Verifica e-mail duplicado (ignorando o próprio)
$stmt_email = $conn->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ?");
$stmt_email->execute([$email, $id]);
if ($stmt_email->fetch()) {
    header("Location: usuario_editar.php?id={$id}&erro=email");
    exit();
}

// Segurança: um admin NÃO pode remover o próprio status de admin (evita ficar sem admin)
$is_self = (int) $_SESSION['usuario_id'] === $id;
if ($is_self) {
    $novo_admin = 1;
}

// Monta o UPDATE
if ($nova_senha !== '') {
    $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios SET nome = ?, email = ?, tipo = ?, crn = ?, admin = ?, senha = ? WHERE id = ?";
    $params = [$nome, $email, $tipo, $crn, $novo_admin, $hash, $id];
} else {
    $sql = "UPDATE usuarios SET nome = ?, email = ?, tipo = ?, crn = ?, admin = ? WHERE id = ?";
    $params = [$nome, $email, $tipo, $crn, $novo_admin, $id];
}

if ($conn->prepare($sql)->execute($params)) {
    // Se editou o próprio perfil, atualiza a sessão
    if ($is_self && isset($_SESSION['usuario_nome'])) {
        $_SESSION['usuario_nome'] = $nome;
        $_SESSION['usuario_tipo'] = $tipo;
        if (isset($_SESSION['usuario_admin'])) {
            $_SESSION['usuario_admin'] = $novo_admin;
        }
    }
    header("Location: usuarios.php?msg=editado");
    exit();
} else {
    header("Location: usuario_editar.php?id={$id}&erro=banco");
    exit();
}
