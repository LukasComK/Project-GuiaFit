<?php
// --- CORREÇÃO DE CAMINHO ---
$root = dirname(__DIR__, 3); // Sobe três níveis de diretório (de /nutricionista/ para a raiz do projeto)
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

// --- SCRIPT DE PROTEÇÃO ---
if (!isset($_SESSION['logado']) || !isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'nutricionista') {
    $type = 'erro';
    $title = urlencode('Acesso Restrito');
    $desc = urlencode('Apenas nutricionistas podem aceder a esta página.');
    $return_url = urlencode($base_url . '/index.php');
    header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
    exit();
}

// --- BUSCA AS RECEITAS DO NUTRICIONISTA AUTENTICADO ---
$nutricionista_id = $_SESSION['usuario_id'];

// Verifica se a coluna status existe (defensivo)
$tem_status = false;
try {
    $stmt_check = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_check->execute();
    $tem_status = (bool) $stmt_check->fetchColumn();
} catch (Exception $e) {
    $tem_status = false;
}

$sql = "SELECT id, titulo, descricao, imagem, avaliacao" . ($tem_status ? ", status, motivo_recusa" : "") . "
        FROM receitas 
        WHERE usuario_id = ? 
        ORDER BY criado_em DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$nutricionista_id]);
$minhas_receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Função para gerar estrelas
function gerarEstrelas($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}

// Retorna o rótulo/classes de cada status de receita
function statusInfo(?string $status): array {
    switch ($status) {
        case 'publicado':
            return ['label' => 'Publicada', 'classe' => 'rec-status-pub'];
        case 'recusado':
            return ['label' => 'Recusada', 'classe' => 'rec-status-rec'];
        case 'analisando':
        default:
            return ['label' => 'Em análise', 'classe' => 'rec-status-ana'];
    }
}
?>
<title>Minhas Receitas - GuiaFit</title>

<main class="receitas-main">
    <!-- CLASSE ATUALIZADA AQUI para um layout mais largo -->
    <div class="minhas-receitas-container">
        <h1>Minhas Receitas Publicadas</h1>
        <p>Aqui pode ver, editar ou excluir as receitas que já publicou na plataforma.</p>
        
        <div class="cards">
            <?php if (count($minhas_receitas) > 0): ?>
                <?php foreach ($minhas_receitas as $receita): ?>
                    <?php if ($tem_status) {
                        $si = statusInfo($receita['status'] ?? null);
                    } else {
                        $si = ['label' => '', 'classe' => ''];
                    } ?>
                    <div class="card">
                        <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $receita['id']; ?>" class="card-link-wrapper">
                            <?php if ($tem_status): ?>
                                <span class="rec-status-badge <?php echo $si['classe']; ?>"><?php echo $si['label']; ?></span>
                            <?php endif; ?>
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
                                </div>
                            </div>
                        </a>
                        <?php if ($tem_status && ($receita['status'] ?? '') === 'recusado' && !empty($receita['motivo_recusa'])): ?>
                            <div class="rec-motivo">
                                <strong>Motivo da recusa:</strong>
                                <?php echo htmlspecialchars($receita['motivo_recusa']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="card-actions">
                            <a href="editar_receita.php?id=<?php echo $receita['id']; ?>" class="btn-edit">Editar</a>
                            <a href="excluir_receita.php?id=<?php echo $receita['id']; ?>" class="btn-delete">Excluir</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-recipes-message">Ainda não publicou nenhuma receita. <a href="adicionar_receita.php">Clique aqui para adicionar a sua primeira!</a></p>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>
