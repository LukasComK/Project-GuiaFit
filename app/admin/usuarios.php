<?php
// --- GESTÃO DE USUÁRIOS (ADMIN) ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

$sql = "SELECT id, nome, email, tipo, crn, pontos, criado_em, admin FROM usuarios";
$params = [];
if ($busca !== '') {
    $sql .= " WHERE nome LIKE ? OR email LIKE ?";
    $termo = '%' . $busca . '%';
    $params[] = $termo;
    $params[] = $termo;
}
$sql .= " ORDER BY criado_em DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Usuários - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <?php if (isset($_GET['msg'])): ?>
            <?php
            $msg_map = [
                'editado' => ['Usuário atualizado com sucesso!', 'sucesso'],
                'excluido' => ['Usuário excluído com sucesso.', 'sucesso'],
                'nao_self' => ['Você não pode excluir a sua própria conta.', 'erro'],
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
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <h1>Gestão de Usuários</h1>
            <p><?php echo count($usuarios); ?> usuário(s) encontrado(s).</p>
        </div>

        <div class="admin-glass" style="margin-bottom:20px;">
            <form method="GET" action="usuarios.php" style="display:flex; gap:10px; flex-wrap:wrap;">
                <input type="text" name="busca" value="<?php echo htmlspecialchars($busca); ?>" placeholder="Buscar por nome ou e-mail..." style="flex:1; min-width:220px; padding:11px 14px; border:2px solid #e9e3f0; border-radius:10px; font-size:0.95em;">
                <button type="submit" class="admin-btn admin-btn-view">Buscar</button>
                <?php if ($busca !== ''): ?>
                    <a href="usuarios.php" class="admin-btn admin-btn-del">Limpar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Tipo</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($usuarios) > 0): ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td><?php echo $u['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($u['nome']); ?>
                                    <?php if (!empty($u['admin'])): ?>
                                        <span class="admin-badge admin">Admin</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <?php $badge = ($u['tipo'] === 'nutricionista') ? 'nutri' : 'comum'; ?>
                                    <span class="admin-badge <?php echo $badge; ?>"><?php echo ucfirst($u['tipo']); ?></span>
                                </td>
                                <td class="admin-actions-cell">
                                    <a href="usuario_editar.php?id=<?php echo $u['id']; ?>" class="admin-btn admin-btn-edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
                                        Editar
                                    </a>
                                    <a href="usuario_excluir.php?id=<?php echo $u['id']; ?>" class="admin-btn admin-btn-del">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                        Excluir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="admin-empty">
                                    <span class="emoji">&#128465;</span>
                                    Nenhum usuário encontrado.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
