<?php
// --- EDITAR USUÁRIO (ADMIN) ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    exit('ID de usuário inválido.');
}
$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT id, nome, email, tipo, crn, preferencias, admin FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$usuario) {
    exit('Usuário não encontrado.');
}
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Editar Usuário - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <?php if (isset($_GET['erro'])): ?>
            <?php
            $erro_msg = [
                'dados' => 'Preencha nome e e-mail válido.',
                'email' => 'Este e-mail já está em uso por outro usuário.',
                'banco' => 'Erro ao salvar no banco de dados.',
            ][$_GET['erro']] ?? 'Ocorreu um erro.';
            ?>
            <div style="padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600; background:#fdeeee; color:#d9534f; border:1px solid #f6d3d3;"><?php echo $erro_msg; ?></div>
        <?php endif; ?>

        <a href="usuarios.php" class="admin-back">&larr; Voltar aos usuários</a>

        <div class="admin-header">
            <div class="admin-header-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
            </div>
            <h1>Editar Usuário</h1>
            <p>Altere os dados do perfil de <strong><?php echo htmlspecialchars($usuario['nome']); ?></strong>.</p>
        </div>

        <div class="admin-glass">
            <form method="POST" action="processa_usuario_editar.php" style="max-width:600px; margin:0 auto;">
                <input type="hidden" name="id" value="<?php echo $usuario['id']; ?>">

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Nome</label>
                <input type="text" name="nome" value="<?php echo htmlspecialchars($usuario['nome']); ?>" required style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em;">

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">E-mail</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>" required style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em;">

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Tipo de conta</label>
                <select name="tipo" style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em; background:#fff;">
                    <option value="comum" <?php echo $usuario['tipo'] === 'comum' ? 'selected' : ''; ?>>Comum</option>
                    <option value="nutricionista" <?php echo $usuario['tipo'] === 'nutricionista' ? 'selected' : ''; ?>>Nutricionista</option>
                </select>

                <?php if ($usuario['tipo'] === 'nutricionista'): ?>
                    <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">CRN</label>
                    <input type="text" name="crn" value="<?php echo htmlspecialchars($usuario['crn'] ?? ''); ?>" style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em;">
                <?php else: ?>
                    <input type="hidden" name="crn" value="">
                <?php endif; ?>

                <label style="display:flex; align-items:center; gap:10px; font-weight:600; color:#555; margin-bottom:18px; cursor:pointer;">
                    <input type="checkbox" name="admin" value="1" <?php echo !empty($usuario['admin']) ? 'checked' : ''; ?> style="width:18px; height:18px;">
                    Marcar como administrador
                </label>

                <hr style="border:none; border-top:1px solid #eee; margin:6px 0 18px;">

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Nova senha <span style="color:#aaa; font-weight:400; font-size:0.85em;">(opcional — deixe vazio para não alterar)</span></label>
                <input type="password" name="nova_senha" placeholder="••••••••" style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em;">

                <div style="display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap;">
                    <a href="usuarios.php" class="admin-btn admin-btn-del">Cancelar</a>
                    <button type="submit" class="admin-btn admin-btn-view">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                        Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
