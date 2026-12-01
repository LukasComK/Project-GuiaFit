<?php
// --- CORREÇÃO DE CAMINHO ---
$root = dirname(__DIR__, 2); // Sobe dois níveis de diretório (de /app/receitas/ para a raiz do projeto)
// Inclui o cabeçalho e a conexão usando o caminho absoluto
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

// --- LÓGICA DA PESQUISA ---
$termo_busca = '';
$receitas = [];

// Verifica se um termo de pesquisa foi enviado
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $termo_busca = trim($_GET['q']);

    // Prepara o termo para a busca com LIKE, adicionando '%'
    $search_param = '%' . $termo_busca . '%';

    // Verifica se a coluna status existe (defensivo)
    $tem_status = false;
    try {
        $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
        $stmt_c->execute();
        $tem_status = (bool) $stmt_c->fetchColumn();
    } catch (Exception $e) { $tem_status = false; }

    // Query que busca receitas publicadas cujo título corresponde ao termo
    $sql = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.avaliacao, u.nome AS autor
            FROM receitas r
            JOIN usuarios u ON r.usuario_id = u.id
            WHERE r.titulo LIKE ?";
    if ($tem_status) {
        $sql .= " AND r.status = 'publicado'";
    }
    $sql .= " ORDER BY r.criado_em DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$search_param]);
    $receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Se nenhum termo de pesquisa foi inserido, redireciona para o início
    header("Location: " . $base_url . "/index.php");
    exit();
}

// Função para gerar estrelas
function gerarEstrelas($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}
?>
<title>Resultados para "<?php echo htmlspecialchars($termo_busca); ?>" - GuiaFit</title>

<main class="receitas-main">
    <div class="minhas-receitas-container">
        <h2 class="section-title">Resultados da busca por: "<?php echo htmlspecialchars($termo_busca); ?>"</h2>
        
        <div class="cards">
            <?php if (count($receitas) > 0): ?>
                <?php foreach ($receitas as $receita): ?>
                    <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $receita['id']; ?>" class="card-link">
                        <div class="card">
                            <img 
                                src="<?php echo $base_url . '/' . htmlspecialchars($receita['imagem']); ?>" 
                                alt="<?php echo htmlspecialchars($receita['titulo']); ?>" 
                                class="card-image"
                                onerror="this.onerror=null;this.src='https://placehold.co/300x200/cccccc/ffffff?text=Imagem+Indisponível';"
                            >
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
                <p class="no-recipes-message">Nenhuma receita encontrada com o termo "<?php echo htmlspecialchars($termo_busca); ?>".</p>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>
