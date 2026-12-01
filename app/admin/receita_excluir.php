<?php
// --- EXCLUIR RECEITA (ADMIN) - PÁGINA DE CONFIRMAÇÃO ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    exit('ID de receita inválido.');
}
$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT id, titulo FROM receitas WHERE id = ?");
$stmt->execute([$id]);
$receita = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$receita) {
    exit('Receita não encontrada.');
}
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Excluir Receita - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <a href="receitas.php" class="admin-back">&larr; Voltar às receitas</a>

        <div class="admin-glass" style="max-width:520px; margin:0 auto; text-align:center;">
            <div style="font-size:3em; margin-bottom:14px;">&#9888;&#65039;</div>
            <h2 style="color:#d9534f; margin-bottom:12px;">Excluir receita</h2>
            <p style="font-weight:700; color:#333; font-size:1.1em; margin-bottom:8px;"><?php echo htmlspecialchars($receita['titulo']); ?></p>
            <p style="color:#d9534f; font-size:0.9em; margin-bottom:22px;">Esta ação removerá a receita, seus comentários e avaliações. Não pode ser desfeita.</p>

            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                <a href="receitas.php" class="admin-btn admin-btn-edit" style="padding:11px 22px;">Cancelar</a>
                <form method="POST" action="processa_receita_excluir.php" id="form-excluir-receita">
                    <input type="hidden" name="id" value="<?php echo $receita['id']; ?>">
                </form>
                <button type="button" class="admin-btn admin-btn-del" style="padding:11px 22px;"
                    data-open-modal
                    data-form="form-excluir-receita"
                    data-titulo="Excluir receita"
                    data-descricao="Tem certeza que deseja excluir definitivamente esta receita e todos os seus comentários e avaliações? Esta ação não pode ser desfeita.">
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
