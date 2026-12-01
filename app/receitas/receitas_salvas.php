<?php
// --- CORREÇÃO DE CAMINHO APLICADA AQUI ---
$root = dirname(__DIR__, 2); // Sobe dois níveis de diretório (de /app/receitas/ para a raiz do projeto)
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

// Proteção: Garante que apenas utilizadores autenticados possam ver esta página
if (!isset($_SESSION['logado'])) {
    header("Location: " . $base_url . "/app/login/login.php?erro=naologado");
    exit();
}

// --- FILTRO POR PREFERÊNCIAS (CATEGORIAS) E BUSCA POR TEXTO ---
$preferencias_ativas = [];
$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

if (isset($_GET['filtrar']) && !empty($_GET['preferencias']) && is_array($_GET['preferencias'])) {
    foreach ($_GET['preferencias'] as $pref) {
        if (trim($pref) !== '') {
            $preferencias_ativas[] = trim($pref);
        }
    }
}

// Verifica se a tabela receitas tem a coluna preferencias (defensivo, igual ao processa_receita.php)
$tem_coluna_preferencias = false;
try {
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'preferencias'");
    $stmt_check->execute();
    $tem_coluna_preferencias = (bool) $stmt_check->fetchColumn();
} catch (Exception $e) {
    $tem_coluna_preferencias = false;
}

// Verifica se a tabela receitas tem a coluna status (defensivo)
$tem_coluna_status = false;
try {
    $stmt_check2 = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_check2->execute();
    $tem_coluna_status = (bool) $stmt_check2->fetchColumn();
} catch (Exception $e) {
    $tem_coluna_status = false;
}

// 1. Busca os IDs das receitas salvas do utilizador
$sql_user = "SELECT receitas_salvas FROM usuarios WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->execute([$_SESSION['usuario_id']]);
$saved_recipes_string = $stmt_user->fetchColumn();

$receitas = [];
$total_salvas = 0;

// 2. Se o utilizador tiver receitas salvas, busca os detalhes delas
if (!empty($saved_recipes_string)) {
    // Cria placeholders (?) para a query IN() de forma segura
    $saved_ids = explode(',', $saved_recipes_string);
    $total_salvas = count($saved_ids);
    $placeholders = implode(',', array_fill(0, count($saved_ids), '?'));
    $params = $saved_ids;

    $sql = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.avaliacao, " . ($tem_coluna_preferencias ? "r.preferencias, " : "") . "u.nome AS autor
            FROM receitas r
            JOIN usuarios u ON r.usuario_id = u.id
            WHERE r.id IN ($placeholders)";

    // Apenas receitas publicadas (se a coluna status existir)
    if ($tem_coluna_status) {
        $sql .= " AND r.status = 'publicado'";
    }

    // Aplica filtro por preferências se o utilizador selecionou alguma (e a coluna existir)
    if (!empty($preferencias_ativas) && $tem_coluna_preferencias) {
        $condicoes_pref = [];
        foreach ($preferencias_ativas as $pref) {
            $condicoes_pref[] = "r.preferencias LIKE ?";
            $params[] = '%' . $pref . '%';
        }
        $sql .= " AND (" . implode(' OR ', $condicoes_pref) . ")";
    }

    // Aplica busca por texto (título ou descrição) se o utilizador digitou algo
    if ($busca !== '') {
        $sql .= " AND (r.titulo LIKE ? OR r.descricao LIKE ?)";
        $termo = '%' . $busca . '%';
        $params[] = $termo;
        $params[] = $termo;
    }

    $sql .= " ORDER BY r.criado_em DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Lista de preferências/categorias disponíveis para filtrar
$opcoes_preferencias = [
    'Sem Glúten', 'Sem Lactose', 'Vegetariano', 'Sem Oleaginosas',
    'Pouco Carboidrato (Low Carb)', 'Rico em Proteína', 'Baixo Sódio', 'Para Diabéticos',
    'Culinária Rápida (até 30 min)', 'Receitas Económicas', 'Comida Conforto', 'Sobremesas Fit'
];

// Função para gerar estrelas
function gerarEstrelas($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}
?>
<title>Receitas Salvas - GuiaFit</title>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/receitas/receitas_salvas.css">

<main class="rs-body">
    <div class="rs-container">
        <!-- Cabeçalho -->
        <div class="rs-header">
            <div class="rs-header-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
            </div>
            <h2>Minhas Receitas Salvas</h2>
            <p class="rs-header-sub">Guarde aqui as suas favoritas e encontre tudo rapidinho!</p>
        </div>

        <div class="rs-glass-card">
            <?php if ($total_salvas > 0): ?>
            <div class="rs-filter-controls">
                <span class="rs-saved-count">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
                    <?php echo $total_salvas; ?> receita(s) salva(s) &nbsp;•&nbsp; <?php echo count($receitas); ?> exibida(s)
                </span>
                <button id="toggle-filter-form" class="rs-toggle-filter" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    Filtrar
                </button>
            </div>

            <div id="filter-form-container" class="rs-filter-panel <?php echo ((isset($_GET['filtrar']) || $busca !== '') ? 'active' : ''); ?>">
                <form action="receitas_salvas.php" method="GET" class="rs-filter-form">
                    <div class="rs-filter-search">
                        <input
                            type="text"
                            name="busca"
                            placeholder="Buscar pelo título ou descrição..."
                            value="<?php echo htmlspecialchars($busca); ?>"
                        >
                        <svg class="rs-search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </div>

                    <div class="rs-prefs-grid">
                        <?php foreach ($opcoes_preferencias as $preferencia): ?>
                            <label class="rs-pref-chip <?php echo in_array($preferencia, $preferencias_ativas) ? 'checked' : ''; ?>">
                                <input
                                    type="checkbox"
                                    name="preferencias[]"
                                    value="<?php echo htmlspecialchars($preferencia); ?>"
                                    <?php echo in_array($preferencia, $preferencias_ativas) ? 'checked' : ''; ?>
                                >
                                <span class="rs-pref-custom-box">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                </span>
                                <span class="rs-pref-label"><?php echo htmlspecialchars($preferencia); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="rs-filter-actions">
                        <a href="receitas_salvas.php" class="rs-btn-clear">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Limpar Filtros
                        </a>
                        <button type="submit" name="filtrar" value="1" class="rs-btn-apply">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            Aplicar Filtro
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

        <div class="rs-cards">
            <?php if (count($receitas) > 0): ?>
                <?php foreach ($receitas as $receita): ?>
                    <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $receita['id']; ?>" class="rs-card-link">
                        <div class="rs-card">
                            <div class="rs-card-image-wrap">
                                <img
                                    src="<?php echo $base_url . '/' . htmlspecialchars($receita['imagem']); ?>"
                                    alt="<?php echo htmlspecialchars($receita['titulo']); ?>"
                                    class="rs-card-image"
                                    onerror="this.onerror=null;this.src='https://placehold.co/300x200/cccccc/ffffff?text=Imagem+Indisponível';"
                                >
                                <span class="rs-card-saved-badge">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
                                    Salva
                                </span>
                            </div>
                            <div class="rs-card-content">
                                <h3><?php echo htmlspecialchars($receita['titulo']); ?></h3>
                                <p><?php echo htmlspecialchars(substr($receita['descricao'], 0, 100)) . '...'; ?></p>
                                <div class="rs-card-footer">
                                    <div class="rs-rating">
                                        <span class="rs-stars"><?php echo gerarEstrelas($receita['avaliacao']); ?></span>
                                        <span class="rs-rating-num">(<?php echo number_format($receita['avaliacao'], 1, '.'); ?>)</span>
                                    </div>
                                    <span class="rs-card-author">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        <?php echo htmlspecialchars($receita['autor']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php elseif ($total_salvas > 0): ?>
                <div class="rs-empty">
                    <div class="rs-empty-icon"><span>&#128270;</span></div>
                    <h3>Nenhuma receita encontrada</h3>
                    <p>Nenhuma receita salva corresponde aos filtros selecionados.</p>
                    <a href="receitas_salvas.php" class="rs-empty-cta">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        Limpar Filtros
                    </a>
                </div>
            <?php else: ?>
                <div class="rs-empty">
                    <div class="rs-empty-icon"><span>&#128155;</span></div>
                    <h3>Nenhuma receita salva ainda</h3>
                    <p>Que tal explorar o catálogo e salvar as suas preferidas?</p>
                    <a href="<?php echo $base_url; ?>/app/receitas/catalogo.php" class="rs-empty-cta">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        Explorar Catálogo
                    </a>
                </div>
            <?php endif; ?>
        </div>
        </div>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('toggle-filter-form');
        const filterContainer = document.getElementById('filter-form-container');

        if (toggleBtn && filterContainer) {
            toggleBtn.addEventListener('click', () => {
                filterContainer.classList.toggle('active');
            });
        }

        // Feedback visual nos chips de preferência marcados
        document.querySelectorAll('.rs-pref-chip input').forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                checkbox.closest('.rs-pref-chip').classList.toggle('checked', checkbox.checked);
            });
        });
    });
</script>

</body>
</html>
