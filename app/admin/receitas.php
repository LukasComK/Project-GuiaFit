<?php
// --- GESTÃO DE RECEITAS (ADMIN) ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

$sql = "SELECT r.id, r.titulo, r.avaliacao, r.criado_em, u.nome AS autor";
$tem_status = false;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    $tem_status = (bool) $stmt_c->fetchColumn();
} catch (Exception $e) { $tem_status = false; }
if ($tem_status) {
    $sql .= ", r.status";
}
$sql .= " FROM receitas r
        JOIN usuarios u ON r.usuario_id = u.id";
$params = [];
if ($busca !== '') {
    $sql .= " WHERE r.titulo LIKE ? OR u.nome LIKE ?";
    $termo = '%' . $busca . '%';
    $params[] = $termo;
    $params[] = $termo;
}
$sql .= " ORDER BY r.criado_em DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Receitas - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <?php if (isset($_GET['msg'])): ?>
            <?php
            $msg_map = [
                'editada' => ['Receita atualizada com sucesso!', 'sucesso'],
                'excluida' => ['Receita excluída com sucesso.', 'sucesso'],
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
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
            </div>
            <h1>Gestão de Receitas</h1>
            <p><?php echo count($receitas); ?> receita(s) encontrada(s).</p>
        </div>

        <div class="admin-glass" style="margin-bottom:20px;">
            <form method="GET" action="receitas.php" style="display:flex; gap:10px; flex-wrap:wrap;">
                <input type="text" name="busca" value="<?php echo htmlspecialchars($busca); ?>" placeholder="Buscar por título ou autor..." style="flex:1; min-width:220px; padding:11px 14px; border:2px solid #e9e3f0; border-radius:10px; font-size:0.95em;">
                <button type="submit" class="admin-btn admin-btn-view">Buscar</button>
                <?php if ($busca !== ''): ?>
                    <a href="receitas.php" class="admin-btn admin-btn-del">Limpar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Avaliação</th>
                        <?php if ($tem_status): ?><th>Status</th><?php endif; ?>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($receitas) > 0): ?>
                        <?php foreach ($receitas as $r): ?>
                            <tr>
                                <td><?php echo $r['id']; ?></td>
                                <td><?php echo htmlspecialchars($r['titulo']); ?></td>
                                <td><?php echo htmlspecialchars($r['autor']); ?></td>
                                <td><?php echo number_format($r['avaliacao'], 1, '.'); ?> &#9733;</td>
                                <?php if ($tem_status): ?>
                                <td>
                                    <?php
                                    $st = $r['status'] ?? 'analisando';
                                    $stClasse = $st === 'publicado' ? 'admin-badge' . ' admin' : ($st === 'recusado' ? 'admin-btn-del' : '');
                                    $cor = $st === 'publicado' ? 'background:#e0f0fa; color:#2e86de;' : ($st === 'recusado' ? 'background:#fdeeee; color:#d9534f;' : 'background:#fff3d6; color:#b87b00;');
                                    $stLabel = $st === 'publicado' ? 'Publicada' : ($st === 'recusado' ? 'Recusada' : 'Em análise');
                                    ?>
                                    <span class="admin-badge" style="<?php echo $cor; ?>"><?php echo $stLabel; ?></span>
                                </td>
                                <?php endif; ?>
                                <td class="admin-actions-cell">
                                    <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $r['id']; ?>" class="admin-btn admin-btn-view">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Ver
                                    </a>
                                    <a href="receita_editar.php?id=<?php echo $r['id']; ?>" class="admin-btn admin-btn-edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
                                        Editar
                                    </a>
                                    <a href="receita_excluir.php?id=<?php echo $r['id']; ?>" class="admin-btn admin-btn-del">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                        Excluir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $tem_status ? 6 : 5; ?>">
                                <div class="admin-empty">
                                    <span class="emoji">&#127859;</span>
                                    Nenhuma receita encontrada.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
