<?php
// --- EDITAR RECEITA (ADMIN) ---
require_once __DIR__ . '/_auth.php';
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    exit('ID de receita inválido.');
}
$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM receitas WHERE id = ?");
$stmt->execute([$id]);
$receita = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$receita) {
    exit('Receita não encontrada.');
}

// Lista de preferências
$opcoes_preferencias = ['Sem Glúten','Sem Lactose','Vegetariano','Sem Oleaginosas','Pouco Carboidrato (Low Carb)','Rico em Proteína','Baixo Sódio','Para Diabéticos','Culinária Rápida (até 30 min)','Receitas Económicas','Comida Conforto','Sobremesas Fit'];
$prefs_salvas = !empty($receita['preferencias']) ? explode(',', $receita['preferencias']) : [];

// Verifica se a coluna preferencias existe
$tem_pref = false;
try {
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'preferencias'");
    $stmt_check->execute();
    $tem_pref = (bool) $stmt_check->fetchColumn();
} catch (Exception $e) {
    $tem_pref = false;
}

// Verifica se a coluna status existe (defensivo)
$tem_status = false;
$tem_motivo = false;
try {
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_check->execute();
    $tem_status = (bool) $stmt_check->fetchColumn();
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'motivo_recusa'");
    $stmt_check->execute();
    $tem_motivo = (bool) $stmt_check->fetchColumn();
} catch (Exception $e) {
    $tem_status = false;
    $tem_motivo = false;
}
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Editar Receita - Painel Admin</title>

<main class="admin-body">
    <div class="admin-wrap">
        <?php if (isset($_GET['erro'])): ?>
            <div style="padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600; background:#fdeeee; color:#d9534f; border:1px solid #f6d3d3;">
                <?php echo $_GET['erro'] === 'vazio' ? 'Preencha título, ingredientes e modo de preparo.' : 'Erro ao salvar no banco de dados.'; ?>
            </div>
        <?php endif; ?>

        <a href="receitas.php" class="admin-back">&larr; Voltar às receitas</a>

        <div class="admin-header">
            <div class="admin-header-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
            </div>
            <h1>Editar Receita</h1>
            <p>Edite os dados da receita <strong><?php echo htmlspecialchars($receita['titulo']); ?></strong>.</p>
        </div>

        <div class="admin-glass">
            <form method="POST" action="processa_receita_editar.php" style="max-width:700px; margin:0 auto;">
                <input type="hidden" name="id" value="<?php echo $receita['id']; ?>">

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Título</label>
                <input type="text" name="titulo" value="<?php echo htmlspecialchars($receita['titulo']); ?>" required style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em;">

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Descrição curta</label>
                <textarea name="descricao" rows="2" style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em; font-family:inherit;"><?php echo htmlspecialchars($receita['descricao']); ?></textarea>

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Ingredientes</label>
                <textarea name="ingredientes" rows="6" required style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em; font-family:monospace;"><?php echo htmlspecialchars($receita['ingredientes']); ?></textarea>

                <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Modo de Preparo</label>
                <textarea name="modo_preparo" rows="7" required style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em; font-family:monospace;"><?php echo htmlspecialchars($receita['modo_preparo']); ?></textarea>

                <?php if ($tem_pref): ?>
                    <label style="display:block; font-weight:600; color:#555; margin-bottom:8px;">Preferências / Categorias</label>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:8px; margin-bottom:20px;">
                        <?php foreach ($opcoes_preferencias as $pref): ?>
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9em; color:#555; cursor:pointer;">
                                <input type="checkbox" name="preferencias[]" value="<?php echo htmlspecialchars($pref); ?>" <?php echo in_array($pref, $prefs_salvas) ? 'checked' : ''; ?> style="width:16px; height:16px;">
                                <?php echo htmlspecialchars($pref); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($tem_status): ?>
                    <label style="display:block; font-weight:600; color:#555; margin-bottom:8px;">Status de publicação</label>
                    <select name="status" style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em; background:#fff;">
                        <?php $st_atual = $receita['status'] ?? 'analisando'; ?>
                        <option value="analisando" <?php echo $st_atual === 'analisando' ? 'selected' : ''; ?>>Em análise</option>
                        <option value="publicado" <?php echo $st_atual === 'publicado' ? 'selected' : ''; ?>>Publicada</option>
                        <option value="recusado" <?php echo $st_atual === 'recusado' ? 'selected' : ''; ?>>Recusada</option>
                    </select>
                <?php endif; ?>

                <?php if ($tem_status && $tem_motivo): ?>
                    <label style="display:block; font-weight:600; color:#555; margin-bottom:6px;">Motivo da recusa</label>
                    <textarea name="motivo_recusa" rows="3" placeholder="Informe o motivo (exibido ao nutricionista se a receita for recusada)..." style="width:100%; padding:12px 14px; border:2px solid #e9e3f0; border-radius:10px; margin-bottom:18px; font-size:0.95em; font-family:inherit;"><?php echo htmlspecialchars($receita['motivo_recusa'] ?? ''); ?></textarea>
                <?php endif; ?>

                <div style="display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap;">
                    <a href="receitas.php" class="admin-btn admin-btn-del">Cancelar</a>
                    <button type="submit" class="admin-btn admin-btn-view">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</main>
