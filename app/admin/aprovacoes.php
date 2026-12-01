<?php
// --- APROVAÇÃO DE RECEITAS (ADMIN) ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

// Verifica se a coluna status existe (defensivo)
$tem_status = false;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    $tem_status = (bool) $stmt_c->fetchColumn();
} catch (Exception $e) { $tem_status = false; }

// Filtro por status
$filtro = isset($_GET['filtro']) && in_array($_GET['filtro'], ['analisando', 'publicado', 'recusado'], true)
    ? $_GET['filtro'] : 'analisando';

if ($tem_status) {
    $sql = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.preferencias, r.status, r.motivo_recusa, r.criado_em, u.nome AS autor
            FROM receitas r
            JOIN usuarios u ON r.usuario_id = u.id
            WHERE r.status = ?
            ORDER BY r.criado_em DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$filtro]);
} else {
    $sql = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.preferencias, r.criado_em, u.nome AS autor
            FROM receitas r
            JOIN usuarios u ON r.usuario_id = u.id
            ORDER BY r.criado_em DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
}
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contadores para os botões de filtro
$cont_ana = 0; $cont_pub = 0; $cont_rec = 0;
if ($tem_status) {
    $cont_ana = (int)$conn->query("SELECT COUNT(*) FROM receitas WHERE status='analisando'")->fetchColumn();
    $cont_pub = (int)$conn->query("SELECT COUNT(*) FROM receitas WHERE status='publicado'")->fetchColumn();
    $cont_rec = (int)$conn->query("SELECT COUNT(*) FROM receitas WHERE status='recusado'")->fetchColumn();
}
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Aprovação de Receitas - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <?php if (isset($_GET['msg'])): ?>
            <?php
            $msg_map = [
                'aprovada' => ['Receita aprovada e publicada com sucesso!', 'sucesso'],
                'recusada' => ['Receita recusada. O autor recebeu o motivo.', 'sucesso'],
                'erro' => ['Ocorreu um erro. Tente novamente.', 'erro'],
            ];
            $m = $msg_map[$_GET['msg']] ?? [null, null];
            if ($m[0]):
            ?>
            <div style="padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;
                <?php echo $m[1] === 'sucesso' ? 'background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9;' : 'background:#fdeeee; color:#d9534f; border:1px solid #f6d3d3;'; ?>">
                <?php echo $m[0]; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>

        <a href="dashboard.php" class="admin-back">&larr; Voltar ao painel</a>

        <div class="admin-header">
            <div class="admin-header-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"></path><circle cx="12" cy="12" r="10"></circle></svg>
            </div>
            <h1>Aprovação de Receitas</h1>
            <p>Revise e aprove as receitas enviadas pelos nutricionistas.</p>
        </div>

        <?php if ($tem_status): ?>
        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-bottom:24px;">
            <a href="aprovacoes.php?filtro=analisando" class="admin-btn <?php echo $filtro==='analisando' ? 'admin-btn-view' : 'admin-btn-edit'; ?>" style="padding:10px 18px;">
                Em análise (<?php echo $cont_ana; ?>)
            </a>
            <a href="aprovacoes.php?filtro=publicado" class="admin-btn <?php echo $filtro==='publicado' ? 'admin-btn-view' : 'admin-btn-edit'; ?>" style="padding:10px 18px;">
                Publicadas (<?php echo $cont_pub; ?>)
            </a>
            <a href="aprovacoes.php?filtro=recusado" class="admin-btn <?php echo $filtro==='recusado' ? 'admin-btn-view' : 'admin-btn-edit'; ?>" style="padding:10px 18px;">
                Recusadas (<?php echo $cont_rec; ?>)
            </a>
        </div>
        <?php endif; ?>
<?php if (count($receitas) > 0): ?>
            <?php foreach ($receitas as $rec): ?>
                <div class="admin-glass" style="margin-bottom:18px;">
                    <div style="display:flex; gap:16px; flex-wrap:wrap;">
                        <?php if (!empty($rec['imagem'])): ?>
                            <img src="<?php echo $base_url . '/' . htmlspecialchars($rec['imagem']); ?>" alt=""
                                 style="width:120px; height:90px; object-fit:cover; border-radius:10px; flex-shrink:0;"
                                 onerror="this.style.display='none';">
                        <?php endif; ?>
                        <div style="flex:1; min-width:220px;">
                            <h3 style="margin:0 0 6px; color:#333;"><?php echo htmlspecialchars($rec['titulo']); ?></h3>
                            <p style="margin:0 0 4px; color:#777; font-size:0.88em;">Por: <strong><?php echo htmlspecialchars($rec['autor']); ?></strong></p>
                            <p style="margin:0 0 8px; color:#666; font-size:0.88em;"><?php echo htmlspecialchars(substr($rec['descricao'], 0, 160)); ?>...</p>
                            <?php if ($tem_status && ($rec['status'] ?? '') === 'recusado'): ?>
                                <span style="display:inline-block; padding:5px 12px; border-radius:20px; font-size:0.78em; font-weight:700; background:#fdeeee; color:#d9534f;">Recusada</span>
                                <?php if (!empty($rec['motivo_recusa'])): ?>
                                    <p style="margin:8px 0 0; padding:8px 10px; background:#fdeeee; border-radius:8px; color:#c0392b; font-size:0.85em;"><strong>Motivo:</strong> <?php echo htmlspecialchars($rec['motivo_recusa']); ?></p>
                                <?php endif; ?>
                            <?php elseif ($tem_status && ($rec['status'] ?? '') === 'publicado'): ?>
                                <span style="display:inline-block; padding:5px 12px; border-radius:20px; font-size:0.78em; font-weight:700; background:#e8f5e9; color:#2e7d32;">Publicada</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap; margin-top:16px; align-items:center;">
                        <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $rec['id']; ?>" class="admin-btn admin-btn-view">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            Ver
                        </a>

                        <?php if ($tem_status && ($rec['status'] ?? '') === 'analisando'): ?>
                            <form method="POST" action="processa_aprovacao.php" style="margin:0;">
                                <input type="hidden" name="id" value="<?php echo $rec['id']; ?>">
                                <input type="hidden" name="acao" value="aprovar">
                                <button type="submit" class="admin-btn admin-btn-edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"></path></svg>
                                    Aprovar
                                </button>
                            </form>

                            <button type="button" class="admin-btn admin-btn-del"
                                data-open-modal data-form="form-recusar-<?php echo $rec['id']; ?>"
                                data-titulo="Recusar receita"
                                data-descricao="Informe o motivo da recusa. O nutricionista verá esta mensagem.">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                Recusar
                            </button>
                            <form id="form-recusar-<?php echo $rec['id']; ?>" method="POST" action="processa_aprovacao.php" style="display:none;">
                                <input type="hidden" name="id" value="<?php echo $rec['id']; ?>">
                                <input type="hidden" name="acao" value="recusar">
                                <textarea name="motivo" required></textarea>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="admin-glass">
                <div class="admin-empty">
                    <span class="emoji">&#128236;</span>
                    Nenhuma receita neste status.
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
<!-- Modal de confirmação (recusa com motivo) -->
<div id="adminConfirmModal" class="admin-modal">
    <div class="admin-modal-box">
        <div class="admin-modal-icon">&#9888;&#65039;</div>
        <h3 class="admin-modal-titulo">Confirmar ação</h3>
        <p class="admin-modal-descricao"></p>
        <input type="hidden" id="modal-form-id" value="">
        <div class="admin-modal-actions" style="flex-direction:column; align-items:stretch;">
            <div id="modal-motivo-wrap"></div>
            <div style="display:flex; gap:12px; justify-content:center;">
                <button type="button" id="modal-cancel" class="admin-btn admin-btn-edit" style="padding:10px 18px;">Cancelar</button>
                <button type="button" id="modal-confirm" class="admin-btn admin-btn-del" style="padding:10px 18px;">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('adminConfirmModal');
        if (!modal) return;
        var targetInput = document.getElementById('modal-form-id');
        var cancelBtn = document.getElementById('modal-cancel');
        var confirmBtn = document.getElementById('modal-confirm');
        var motivoWrap = document.getElementById('modal-motivo-wrap');

        function fechar() { modal.classList.remove('active'); }

        document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var formId = btn.getAttribute('data-form');
                targetInput.value = formId;
                modal.querySelector('.admin-modal-titulo').textContent = btn.getAttribute('data-titulo') || 'Confirmar';
                modal.querySelector('.admin-modal-descricao').textContent = btn.getAttribute('data-descricao') || '';

                var form = document.getElementById(formId);
                var textarea = form ? form.querySelector('textarea[name="motivo"]') : null;
                motivoWrap.innerHTML = '';
                if (textarea) {
                    var clone = textarea.cloneNode(true);
                    clone.id = '';
                    clone.placeholder = 'Digite o motivo da recusa...';
                    clone.style.cssText = 'width:100%; padding:10px 12px; border:2px solid #e9e3f0; border-radius:10px; font-family:inherit; margin-bottom:14px; min-height:80px; box-sizing:border-box; resize:vertical;';
                    motivoWrap.appendChild(clone);
                }
                modal.classList.add('active');
            });
        });

        if (confirmBtn) confirmBtn.addEventListener('click', function () {
            var form = document.getElementById(targetInput.value);
            if (!form) { fechar(); return; }
            var textarea = form.querySelector('textarea[name="motivo"]');
            if (textarea) {
                var clone = motivoWrap.querySelector('textarea');
                textarea.value = clone ? clone.value : '';
                if (!textarea.value.trim()) {
                    var clone2 = motivoWrap.querySelector('textarea');
                    if (clone2) clone2.focus();
                    return;
                }
            }
            form.submit();
        });

        if (cancelBtn) cancelBtn.addEventListener('click', fechar);
        modal.addEventListener('click', function (e) { if (e.target === modal) fechar(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fechar(); });
    });
})();
</script>