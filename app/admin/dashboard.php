<?php
// --- DASHBOARD DO ADMINISTRADOR ---
require_once __DIR__ . '/_auth.php';

// Inclui o cabeçalho (navbar) — a sessão já foi iniciada no _auth.php
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';

// Consulta as estatísticas
$total_usuarios = (int) $conn->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_nutricionistas = (int) $conn->query("SELECT COUNT(*) FROM usuarios WHERE tipo='nutricionista'")->fetchColumn();
$total_receitas = (int) $conn->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_comentarios = (int) $conn->query("SELECT COUNT(*) FROM comentarios")->fetchColumn();

// Contagem de receitas pendentes de aprovação
$pendentes_aprovacao = 0;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    if ($stmt_c->fetchColumn()) {
        $pendentes_aprovacao = (int) $conn->query("SELECT COUNT(*) FROM receitas WHERE status='analisando'")->fetchColumn();
    }
} catch (Exception $e) { }
?>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css">
<title>Painel de Administração - GuiaFit</title>

<main class="admin-body">
    <div class="admin-wrap">
        <div class="admin-header">
            <div class="admin-header-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a7 7 0 0 1 4.5 12.4A6 6 0 1 0 12 22a5 5 0 0 0 3.1-8.2A7 7 0 0 1 12 2z"></path><path d="M12 9a3 3 0 1 0 3 3"></path></svg>
            </div>
            <h1>Painel de Administração</h1>
            <p>Gerencie usuários, receitas e comentários da plataforma GuiaFit.</p>
        </div>

        <div class="admin-stats">
            <div class="admin-stat-card">
                <div class="stat-value"><?php echo number_format($total_usuarios); ?></div>
                <div class="stat-label">Total de Usuários</div>
            </div>
            <div class="admin-stat-card">
                <div class="stat-value"><?php echo number_format($total_nutricionistas); ?></div>
                <div class="stat-label">Nutricionistas</div>
            </div>
            <div class="admin-stat-card">
                <div class="stat-value"><?php echo number_format($total_receitas); ?></div>
                <div class="stat-label">Receitas</div>
            </div>
            <div class="admin-stat-card">
                <div class="stat-value"><?php echo number_format($total_comentarios); ?></div>
                <div class="stat-label">Comentários</div>
            </div>
            <?php if ($pendentes_aprovacao > 0): ?>
            <div class="admin-stat-card" style="border-left-color:#f0a500;">
                <div class="stat-value" style="color:#f0a500;"><?php echo number_format($pendentes_aprovacao); ?></div>
                <div class="stat-label">Receitas em análise</div>
            </div>
            <?php endif; ?>
        </div>

        <div class="admin-glass">
            <h2 class="admin-section-title">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg>
                Áreas de Gestão
            </h2>
            <div class="admin-grid-links">
                <a href="aprovacoes.php" class="admin-link-card">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"></path><circle cx="12" cy="12" r="10"></circle></svg>
                    <div>
                        <h4>Aprovação de Receitas</h4>
                        <p><?php echo $pendentes_aprovacao; ?> pendente(s) de revisão</p>
                    </div>
                </a>
                <a href="usuarios.php" class="admin-link-card">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    <div>
                        <h4>Usuários</h4>
                        <p>Editar e excluir perfis</p>
                    </div>
                </a>
                <a href="receitas.php" class="admin-link-card">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    <div>
                        <h4>Receitas</h4>
                        <p>Editar e excluir receitas</p>
                    </div>
                </a>
                <a href="comentarios.php" class="admin-link-card">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    <div>
                        <h4>Comentários</h4>
                        <p>Moderar comentários</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</main>
