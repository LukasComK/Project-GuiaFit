<?php
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

// Validação de Segurança
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: " . $base_url . "/index.php");
    exit();
}
$nutricionista_id = $_GET['id'];

// Busca os dados do nutricionista
$sql = "SELECT id, nome, email, tipo, cpf, crn, telefone, preferencias, foto_perfil, criado_em
        FROM usuarios 
        WHERE id = ? AND tipo = 'nutricionista'";
$stmt = $conn->prepare($sql);
$stmt->execute([$nutricionista_id]);
$nutricionista = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nutricionista) {
    header("Location: " . $base_url . "/index.php");
    exit();
}

// Verifica se a coluna status existe (defensivo)
$tem_status = false;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    $tem_status = (bool) $stmt_c->fetchColumn();
} catch (Exception $e) { $tem_status = false; }

// Busca as receitas publicadas do nutricionista
$sql_receitas = "SELECT id, titulo, descricao, imagem, avaliacao, criado_em
                 FROM receitas 
                 WHERE usuario_id = ?";
if ($tem_status) {
    $sql_receitas .= " AND status = 'publicado'";
}
$sql_receitas .= " ORDER BY criado_em DESC";
$stmt_receitas = $conn->prepare($sql_receitas);
$stmt_receitas->execute([$nutricionista_id]);
$receitas = $stmt_receitas->fetchAll(PDO::FETCH_ASSOC);

// Busca a média de avaliação das receitas publicadas
$sql_media = "SELECT AVG(avaliacao) as media, COUNT(*) as total
              FROM receitas 
              WHERE usuario_id = ?";
if ($tem_status) {
    $sql_media .= " AND status = 'publicado'";
}
$stmt_media = $conn->prepare($sql_media);
$stmt_media->execute([$nutricionista_id]);
$estatisticas = $stmt_media->fetch(PDO::FETCH_ASSOC);

$media_avaliacao = $estatisticas['media'] ? number_format($estatisticas['media'], 1, '.') : '0.0';
$total_receitas = $estatisticas['total'];

// Função para gerar estrelas
function gerarEstrelasPerfil($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}

// Foto de perfil
$foto_perfil = !empty($nutricionista['foto_perfil']) ? $base_url . '/' . $nutricionista['foto_perfil'] : null;

// Data de cadastro formatada
$data_cadastro = date('d/m/Y', strtotime($nutricionista['criado_em']));
?>
<title><?php echo htmlspecialchars($nutricionista['nome']); ?> - Nutricionista | GuiaFit</title>

<main class="perfil-nutri-main">
    <div class="perfil-nutri-container">
        <!-- Cabeçalho do Perfil -->
        <div class="perfil-nutri-header">
            <div class="perfil-nutri-foto">
                <?php if ($foto_perfil): ?>
                    <img src="<?php echo $foto_perfil; ?>" alt="Foto de <?php echo htmlspecialchars($nutricionista['nome']); ?>">
                <?php else: ?>
                    <div class="perfil-nutri-foto-placeholder">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="perfil-nutri-info">
                <h1><?php echo htmlspecialchars($nutricionista['nome']); ?></h1>
                <div class="perfil-nutri-badges">
                    <span class="perfil-nutri-badge nutri-badge">Nutricionista</span>
                    <?php if (!empty($nutricionista['crn'])): ?>
                        <span class="perfil-nutri-badge crn-badge"><?php echo htmlspecialchars($nutricionista['crn']); ?></span>
                    <?php endif; ?>
                </div>
                <p class="perfil-nutri-membro">Membro desde <?php echo $data_cadastro; ?></p>
                <?php if (!empty($nutricionista['telefone'])): ?>
                    <p class="perfil-nutri-contato">Contato: <?php echo htmlspecialchars($nutricionista['telefone']); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="perfil-nutri-stats">
            <div class="stat-item">
                <span class="stat-value"><?php echo $total_receitas; ?></span>
                <span class="stat-label">Receitas</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?php echo $media_avaliacao; ?></span>
                <span class="stat-label">Avaliação Média</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?php echo gerarEstrelasPerfil($media_avaliacao); ?></span>
                <span class="stat-label">Estrelas</span>
            </div>
        </div>

        <!-- Preferências -->
        <?php if (!empty($nutricionista['preferencias']) && $nutricionista['preferencias'] !== 'Sem preferencias'): ?>
            <div class="perfil-nutri-section">
                <h2>Especialidades</h2>
                <div class="perfil-nutri-preferencias">
                    <?php 
                    $preferencias = explode(',', $nutricionista['preferencias']);
                    foreach ($preferencias as $pref): ?>
                        <span class="pref-tag"><?php echo htmlspecialchars(trim($pref)); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Receitas do Nutricionista -->
        <div class="perfil-nutri-section">
            <h2>Receitas Publicadas</h2>
            
            <?php if (count($receitas) > 0): ?>
                <div class="perfil-nutri-receitas">
                    <?php foreach ($receitas as $receita): ?>
                        <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $receita['id']; ?>" class="perfil-nutri-receita-card">
                            <img src="<?php echo $base_url . '/' . htmlspecialchars($receita['imagem']); ?>" alt="<?php echo htmlspecialchars($receita['titulo']); ?>" class="perfil-nutri-receita-img" onerror="this.src='https://placehold.co/300x200/cccccc/ffffff?text=Sem+Imagem';">
                            <div class="perfil-nutri-receita-content">
                                <h3><?php echo htmlspecialchars($receita['titulo']); ?></h3>
                                <p><?php echo htmlspecialchars(substr($receita['descricao'], 0, 100)) . '...'; ?></p>
                                <div class="perfil-nutri-receita-footer">
                                    <span class="perfil-nutri-stars"><?php echo gerarEstrelasPerfil($receita['avaliacao']); ?></span>
                                    <span class="perfil-nutri-score">(<?php echo number_format($receita['avaliacao'], 1, '.'); ?>)</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="perfil-nutri-sem-receitas">Este nutricionista ainda não publicou receitas.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
/* ========================================= */
/* PERFIL PÚBLICO DO NUTRICIONISTA          */
/* ========================================= */
.perfil-nutri-main {
    display: flex;
    justify-content: center;
    padding: 40px 20px;
    background-color: #f4f4f4;
    min-height: calc(100vh - 80px);
}

.perfil-nutri-container {
    width: 100%;
    max-width: 900px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    padding: 30px;
}

/* Cabeçalho */
.perfil-nutri-header {
    display: flex;
    align-items: center;
    gap: 25px;
    padding-bottom: 25px;
    border-bottom: 2px solid #f0f0f0;
    margin-bottom: 25px;
}

.perfil-nutri-foto {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid #4a7c41;
    background: #e0e0e0;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.perfil-nutri-foto img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.perfil-nutri-foto-placeholder {
    color: #aaa;
    display: flex;
    align-items: center;
    justify-content: center;
}

.perfil-nutri-foto-placeholder svg {
    width: 50px;
    height: 50px;
}

.perfil-nutri-info h1 {
    font-size: 1.8em;
    color: #333;
    margin-bottom: 10px;
}

.perfil-nutri-badges {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}

.perfil-nutri-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 600;
}

.nutri-badge {
    background-color: #e8f5e9;
    color: #2e7d32;
}

.crn-badge {
    background-color: #fff3e0;
    color: #e65100;
}

.perfil-nutri-membro {
    color: #888;
    font-size: 0.85em;
    margin: 0;
}

.perfil-nutri-contato {
    color: #4a7c41;
    font-size: 0.9em;
    font-weight: 600;
    margin: 5px 0 0 0;
}

/* Estatísticas */
.perfil-nutri-stats {
    display: flex;
    justify-content: space-around;
    background: #f9f9f9;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
}

.stat-item {
    text-align: center;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.stat-value {
    font-size: 1.5em;
    font-weight: 700;
    color: #4a7c41;
}

.stat-label {
    font-size: 0.8em;
    color: #888;
}

/* Seções */
.perfil-nutri-section {
    margin-bottom: 30px;
}

.perfil-nutri-section h2 {
    font-size: 1.3em;
    color: #333;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

/* Preferências */
.perfil-nutri-preferencias {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.pref-tag {
    background-color: #f0f7ee;
    color: #4a7c41;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 500;
    border: 1px solid #d5e8d0;
}

/* Receitas */
.perfil-nutri-receitas {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

.perfil-nutri-receita-card {
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    text-decoration: none;
    color: inherit;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid #f0f0f0;
}

.perfil-nutri-receita-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

.perfil-nutri-receita-img {
    width: 100%;
    height: 150px;
    object-fit: cover;
}

.perfil-nutri-receita-content {
    padding: 15px;
}

.perfil-nutri-receita-content h3 {
    font-size: 1em;
    color: #333;
    margin-bottom: 8px;
}

.perfil-nutri-receita-content p {
    font-size: 0.85em;
    color: #666;
    line-height: 1.4;
    margin-bottom: 10px;
}

.perfil-nutri-receita-footer {
    display: flex;
    align-items: center;
    gap: 5px;
}

.perfil-nutri-stars {
    color: #f4c542;
    font-size: 0.9em;
}

.perfil-nutri-score {
    color: #777;
    font-size: 0.8em;
    font-weight: 500;
}

.perfil-nutri-sem-receitas {
    color: #888;
    text-align: center;
    padding: 20px;
}

/* Responsividade */
@media (max-width: 768px) {
    .perfil-nutri-header {
        flex-direction: column;
        text-align: center;
    }
    .perfil-nutri-badges {
        justify-content: center;
    }
    .perfil-nutri-stats {
        flex-direction: column;
        gap: 15px;
    }
    .perfil-nutri-receitas {
        grid-template-columns: 1fr;
    }
}
</style>

</body>
</html>