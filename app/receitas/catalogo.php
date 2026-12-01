<?php
// --- CORREÇÃO DE CAMINHO ---
$root = dirname(__DIR__, 2); // Sobe dois níveis de diretório
// Inclui o cabeçalho, que já inicia a sessão e define a base URL
include $root . '/app/config/header.php';
// Inclui a conexão com a base de dados
require_once $root . '/app/config/config.php';

// --- LÓGICA DE FILTRO ---
$preferencias_ativas = [];
$sql_where = '';
$params = [];
$filtro_tipo = 'todos'; // Valor padrão

if (isset($_GET['filtrar'])) {
    if (!empty($_GET['preferencias']) && is_array($_GET['preferencias'])) {
        $preferencias_ativas = $_GET['preferencias'];
        $sql_conditions = [];
        foreach ($preferencias_ativas as $pref) {
            $sql_conditions[] = "r.preferencias LIKE ?";
            $params[] = '%' . trim($pref) . '%';
        }
        if (!empty($sql_conditions)) {
            $sql_where = " WHERE " . implode(' OR ', $sql_conditions);
        }
    }
} 
else if (isset($_GET['filtro']) && $_GET['filtro'] === 'preferencias' && isset($_SESSION['usuario_id'])) {
    $filtro_tipo = 'preferencias';
    $sql_user = "SELECT preferencias FROM usuarios WHERE id = ?";
    $stmt_user = $conn->prepare($sql_user);
    $stmt_user->execute([$_SESSION['usuario_id']]);
    $user_prefs_string = $stmt_user->fetchColumn();

    if (!empty($user_prefs_string) && $user_prefs_string !== 'Sem preferencias') {
        $preferencias_ativas = explode(',', $user_prefs_string);
        $sql_conditions = [];
        foreach ($preferencias_ativas as $pref) {
            $sql_conditions[] = "r.preferencias LIKE ?";
            $params[] = '%' . trim($pref) . '%';
        }
        if (!empty($sql_conditions)) {
            $sql_where = " WHERE " . implode(' OR ', $sql_conditions);
        }
    }
}

// Monta a query final de busca de receitas (apenas publicadas)
// se a coluna status existir
$tem_status_cat = false;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    $tem_status_cat = (bool) $stmt_c->fetchColumn();
} catch (Exception $e) {
    $tem_status_cat = false;
}

$sql = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.avaliacao, u.nome AS autor
        FROM receitas r
        JOIN usuarios u ON r.usuario_id = u.id";

if ($tem_status_cat) {
    $sql .= " WHERE r.status = 'publicado'";
    if (!empty($sql_where)) {
        // $sql_where começa com " WHERE " -> ajusta para " AND "
        $sql .= " AND " . substr($sql_where, 7);
    }
} else {
    $sql .= $sql_where;
}

$sql .= " ORDER BY r.criado_em DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$opcoes_preferencias = [
    'Sem Glúten', 'Sem Lactose', 'Vegetariano', 'Sem Oleaginosas',
    'Pouco Carboidrato (Low Carb)', 'Rico em Proteína', 'Baixo Sódio', 'Para Diabéticos',
    'Culinária Rápida (até 30 min)', 'Receitas Económicas', 'Comida Conforto', 'Sobremesas Fit'
];

function gerarEstrelas($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}
?>
<title>Catálogo de Receitas - GuiaFit</title>

<main>
    <section class="cards-section">
        <h2 class="section-title">Catálogo de Receitas</h2>
        
        <div class="filter-controls">
            <a href="catalogo.php" class="filter-btn <?php echo ($filtro_tipo === 'todos' && empty($preferencias_ativas) ? 'active' : ''); ?>">Postagens Gerais</a>
            <?php if (isset($_SESSION['logado'])): ?>
                <a href="catalogo.php?filtro=preferencias" class="filter-btn <?php echo ($filtro_tipo === 'preferencias' ? 'active' : ''); ?>">Minhas Preferências</a>
            <?php endif; ?>
            <button id="toggle-filter-form" class="toggle-filter-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                Filtrar
            </button>
        </div>

        <div id="filter-form-container" class="filter-form-container">
            <form action="catalogo.php" method="GET" class="filter-form">
                <div class="preferencias-grid">
                    <?php foreach ($opcoes_preferencias as $preferencia): ?>
                        <label class="checkbox-container-pref">
                            <?php echo htmlspecialchars($preferencia); ?>
                            <input 
                                type="checkbox" 
                                name="preferencias[]" 
                                value="<?php echo htmlspecialchars($preferencia); ?>"
                                <?php echo in_array($preferencia, $preferencias_ativas) ? 'checked' : ''; ?>
                            >
                            <span class="checkmark-pref"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="form-buttons">
                    <button type="submit" name="filtrar" value="1" class="btn-primary">Aplicar Filtro</button>
                </div>
            </form>
        </div>
        
        <div class="cards">
            <?php if (count($receitas) > 0): ?>
                <?php foreach ($receitas as $receita): ?>
                    <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $receita['id']; ?>" class="card-link">
                        <div class="card">
                            <img src="<?php echo $base_url . '/' . htmlspecialchars($receita['imagem']); ?>" alt="<?php echo htmlspecialchars($receita['titulo']); ?>" class="card-image" onerror="this.onerror=null;this.src='https://placehold.co/300x200/cccccc/ffffff?text=Imagem+Indisponível';">
                            <div class="card-content">
                                <h3><?php echo htmlspecialchars($receita['titulo']); ?></h3>
                                <p><?php echo htmlspecialchars(substr($receita['descricao'], 0, 100)) . '...'; ?></p>
                                <div class="card-footer">
                                    <div class="rating">
                                        <?php echo gerarEstrelas($receita['avaliacao']); ?>
                                        <span>(<?php echo number_format($receita['avaliacao'], 1, '.'); ?>)</span>
                                    </div>
                                    <div class="card-author">
                                        <span>Por: <?php echo htmlspecialchars($receita['autor']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-recipes-message">Nenhuma receita encontrada com os filtros selecionados.</p>
            <?php endif; ?>
        </div>
    </section>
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
    });
</script>
</body>
</html>
