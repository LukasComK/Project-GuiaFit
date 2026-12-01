<?php
// --- MODERAÇÃO DE COMENTÁRIOS (ADMIN) ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

$sql = "SELECT c.id, c.comentario, c.data_comentario, c.receita_id, c.usuario_id,
               u.nome AS autor, r.titulo AS receita_titulo
        FROM comentarios c
        JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN receitas r ON c.receita_id = r.id
        ORDER BY c.data_comentario DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Comentários - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <?php if (isset($_GET['msg'])): ?>
            <?php
            $msg_map = [
                'excluido' => ['Comentário excluído com sucesso.', 'sucesso'],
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
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <h1>Moderação de Comentários</h1>
            <p><?php echo count($comentarios); ?> comentário(s) na plataforma.</p>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Autor</th>
                        <th>Comentário</th>
                        <th>Receita</th>
                        <th>Data</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($comentarios) > 0): ?>
                        <?php foreach ($comentarios as $c): ?>
                            <tr>
                                <td><?php echo $c['id']; ?></td>
                                <td><?php echo htmlspecialchars($c['autor']); ?></td>
                                <td style="max-width:300px; word-break:break-word;"><?php echo htmlspecialchars(mb_substr($c['comentario'], 0, 120)); ?></td>
                                <td><?php echo htmlspecialchars(mb_substr($c['receita_titulo'] ?? 'Receita removida', 0, 30)); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($c['data_comentario'])); ?></td>
                                <td class="admin-actions-cell">
                                    <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $c['receita_id']; ?>" class="admin-btn admin-btn-view">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Ver
                                    </a>
                                    <a href="comentario_excluir.php?id=<?php echo $c['id']; ?>" class="admin-btn admin-btn-del">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                        Excluir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="admin-empty">
                                    <span class="emoji">&#128172;</span>
                                    Nenhum comentário ainda.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
