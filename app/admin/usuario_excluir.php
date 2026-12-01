<?php
// --- EXCLUIR USUÁRIO (ADMIN) - PÁGINA DE CONFIRMAÇÃO ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    exit('ID de usuário inválido.');
}
$id = (int) $_GET['id'];

if ($id === (int) $_SESSION['usuario_id']) {
    echo '<p style="text-align:center; padding:40px; font-family:sans-serif;">Você não pode excluir a sua própria conta pelo painel.</p>';
    echo '<p style="text-align:center;"><a href="usuarios.php" style="color:#2f86c4; font-weight:bold;">Voltar aos usuários</a></p>';
    exit();
}

$stmt = $conn->prepare("SELECT id, nome, email, tipo FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$usuario) {
    exit('Usuário não encontrado.');
}
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Excluir Usuário - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <a href="usuarios.php" class="admin-back">&larr; Voltar aos usuários</a>

        <div class="admin-glass" style="max-width:520px; margin:0 auto; text-align:center;">
            <div style="font-size:3em; margin-bottom:14px;">&#9888;&#65039;</div>
            <h2 style="color:#d9534f; margin-bottom:12px;">Excluir usuário</h2>
            <p style="color:#666; margin-bottom:8px;">Tem certeza que deseja excluir:</p>
            <p style="font-weight:700; color:#333; font-size:1.1em;"><?php echo htmlspecialchars($usuario['nome']); ?></p>
            <p style="color:#999; font-size:0.9em; margin-bottom:8px;"><?php echo htmlspecialchars($usuario['email']); ?></p>
            <p style="color:#d9534f; font-size:0.88em; margin-bottom:22px;">Esta ação removerá o perfil, suas receitas, comentários e avaliações. Não pode ser desfeita.</p>

            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                <a href="usuarios.php" class="admin-btn admin-btn-edit" style="padding:11px 22px;">Cancelar</a>
                <form method="POST" action="processa_usuario_excluir.php" id="form-excluir-usuario">
                    <input type="hidden" name="id" value="<?php echo $usuario['id']; ?>">
                </form>
                <button type="button" class="admin-btn admin-btn-del" style="padding:11px 22px;"
                    data-open-modal
                    data-form="form-excluir-usuario"
                    data-titulo="Excluir usuário"
                    data-descricao="Tem certeza que deseja excluir definitivamente este usuário? Esta ação não pode ser desfeita.">
                    Excluir definitivamente
                </button>
            </div>
        </div>
    </div>
</main>

<!-- Modal de confirmação -->
<div id="adminConfirmModal" class="admin-modal">
    <div class="admin-modal-box">
        <div class="admin-modal-icon">&#9888;&#65039;</div>
        <h3 class="admin-modal-titulo">Confirmar ação</h3>
        <p class="admin-modal-descricao"></p>
        <input type="hidden" id="modal-form-id" value="">
        <div class="admin-modal-actions">
            <button type="button" id="modal-cancel" class="admin-btn admin-btn-edit" style="padding:11px 22px;">Cancelar</button>
            <button type="button" id="modal-confirm" class="admin-btn admin-btn-del" style="padding:11px 22px;">Sim, excluir</button>
        </div>
    </div>
</div>
<script src="<?php echo $base_url; ?>/app/admin/admin.js"></script>
