<?php
$root = dirname(__DIR__, 2);
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Validação de Segurança
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: " . $base_url . "/index.php");
    exit();
}
$receita_id = $_GET['id'];

// Busca os detalhes da receita
$sql = "SELECT r.*, u.nome AS autor, u.id AS autor_id, u.tipo AS autor_tipo, u.foto_perfil AS autor_foto FROM receitas r JOIN usuarios u ON r.usuario_id = u.id WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$receita_id]);
$receita = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receita) {
    exit('Receita não encontrada.');
}

// --- CONTROLE DE APROVAÇÃO ---
// Receitas não publicadas só podem ser vistas pelo autor ou por um administrador.
// A coluna status pode não existir até o admin rodar o SQL; nesse caso assume 'publicado'.
$status_receita = 'publicado';
try {
    $stmt_st = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_st->execute();
    if ($stmt_st->fetchColumn()) {
        $status_receita = $receita['status'] ?? 'analisando';
    }
} catch (Exception $e) {
    $status_receita = 'publicado';
}

$eh_autor = isset($_SESSION['usuario_id']) && (int) $receita['autor_id'] === (int) $_SESSION['usuario_id'];
$eh_admin = isset($_SESSION['usuario_admin']) && !empty($_SESSION['usuario_admin']);

if ($status_receita !== 'publicado' && !$eh_autor && !$eh_admin) {
    header("Location: " . $base_url . "/index.php");
    exit();
}

// --- LÓGICA PARA BUSCAR OS COMENTÁRIOS (com likes e respostas) ---
$sql_comments = "SELECT c.id, c.comentario, c.data_comentario, c.comentario_pai_id, u.nome, u.tipo, u.foto_perfil, u.id AS usuario_id,
                 (SELECT COUNT(*) FROM comentario_likes cl WHERE cl.comentario_id = c.id) AS total_likes,
                 (SELECT COUNT(*) FROM comentario_likes cl2 WHERE cl2.comentario_id = c.id AND cl2.usuario_id = ?) AS usuario_curtiu
                 FROM comentarios c
                 JOIN usuarios u ON c.usuario_id = u.id
                 WHERE c.receita_id = ?
                 ORDER BY c.data_comentario ASC";
$stmt_comments = $conn->prepare($sql_comments);
$usuario_logado_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : 0;
$stmt_comments->execute([$usuario_logado_id, $receita_id]);
$comentarios = $stmt_comments->fetchAll(PDO::FETCH_ASSOC);

// --- ORGANIZA EM 1 CAMADA (estilo Facebook/Instagram) ---
// Só existe comentário principal + respostas. Responder uma resposta adiciona ao principal.
$arvore_comentarios = [];
$respostas = [];

// Primeiro: mapeia todos os comentários
foreach ($comentarios as $comentario) {
    $comentario['respostas'] = []; // vai guardar as respostas diretas (1 camada)
    $arvore_comentarios[$comentario['id']] = $comentario;
}

// Segundo: identifica o principal e as respostas
foreach ($arvore_comentarios as $id => $comentario) {
    if ($comentario['comentario_pai_id'] !== null && isset($arvore_comentarios[$comentario['comentario_pai_id']])) {
        // é uma resposta: adiciona como resposta do principal (1 camada)
        $arvore_comentarios[$comentario['comentario_pai_id']]['respostas'][] = $comentario;
        unset($arvore_comentarios[$id]);
    }
}

// Mantém apenas principais (pai = null)
$comentarios_principais = array_values(array_filter($arvore_comentarios, function($c) {
    return $c['comentario_pai_id'] === null;
}));

// --- LÓGICA PARA VERIFICAR RECEITA SALVA E AVALIAÇÃO DO UTILIZADOR ---
$receita_ja_salva = false;
$avaliacao_utilizador = 0;
if (isset($_SESSION['usuario_id'])) {
    $sql_user = "SELECT receitas_salvas FROM usuarios WHERE id = ?";
    $stmt_user = $conn->prepare($sql_user);
    $stmt_user->execute([$_SESSION['usuario_id']]);
    $saved_recipes_string = $stmt_user->fetchColumn();
    if ($saved_recipes_string) {
        $saved_ids = explode(',', $saved_recipes_string);
        if (in_array($receita_id, $saved_ids)) {
            $receita_ja_salva = true;
        }
    }
    $sql_rating = "SELECT nota FROM avaliacoes WHERE receita_id = ? AND usuario_id = ?";
    $stmt_rating = $conn->prepare($sql_rating);
    $stmt_rating->execute([$receita_id, $_SESSION['usuario_id']]);
    $nota = $stmt_rating->fetchColumn();
    if ($nota) {
        $avaliacao_utilizador = $nota;
    }
}

// Função para gerar estrelas estáticas
function gerarEstrelasEstaticas($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}

// Função para renderizar um comentário (principal ou resposta)
// IMPORTANTE: para respostas, o botão "Responder" aponta para o comentário PRINCIPAL
function renderizarComentarioUnico($comentario, $base_url, $receita_id, $principal_id = null, $is_resposta = false) {
    // id ALVO para o campo oculto comentario_pai_id (pai ou o próprio)
    $responder_alvo = $is_resposta ? $principal_id : $comentario['id'];
    // id único do FORMULÁRIO desta instância (baseado no id do comentário),
    // evita duplicar id entre pai e filhos (causava a caixa abrir no lugar errado)
    $form_id = 'resposta-form-' . $comentario['id'];
    
    echo '<div class="fb-comentario-item" id="comentario-' . $comentario['id'] . '">';
    
    // Avatar
    echo '<div class="fb-resposta-avatar">';
    if (!empty($comentario['foto_perfil'])) {
        echo '<img src="' . $base_url . '/' . htmlspecialchars($comentario['foto_perfil']) . '" alt="Foto">';
    } else {
        echo '<span>👤</span>';
    }
    echo '</div>';
    
    // Corpo
    echo '<div class="fb-resposta-body">';
    
    // Bolha
    echo '<div class="fb-resposta-bubble">';
    if ($comentario['tipo'] === 'nutricionista') {
        echo '<a href="' . $base_url . '/app/receitas/perfil_nutricionista.php?id=' . $comentario['usuario_id'] . '" class="autor-link" style="color: #4a7c41 !important; text-decoration: none !important; border-bottom: none !important; font-weight: 600;">';
        echo '<strong>' . htmlspecialchars($comentario['nome']) . '</strong>';
        echo '</a>';
        echo '<span class="nutricionista-tag">Nutricionista</span>';
    } else {
        echo '<strong>' . htmlspecialchars($comentario['nome']) . '</strong>';
    }
    echo '<p class="fb-resposta-texto">' . nl2br(htmlspecialchars($comentario['comentario'])) . '</p>';
    echo '</div>';
    
    // Ações
    echo '<div class="fb-resposta-acoes">';
    if (isset($_SESSION['logado'])) {
        echo '<button type="button" class="btn-like ' . ($comentario['usuario_curtiu'] ? 'curtido' : '') . '" data-comentario-id="' . $comentario['id'] . '">';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="' . ($comentario['usuario_curtiu'] ? 'currentColor' : 'none') . '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>';
        echo '<span class="like-count">' . $comentario['total_likes'] . '</span>';
        echo '</button>';
        echo '<button type="button" class="fb-responder-acao" data-form-id="' . $form_id . '">Responder</button>';
    } else {
        echo '<span class="like-count-static">👍 ' . $comentario['total_likes'] . '</span>';
    }
    echo '<span class="fb-resposta-data">' . date('d/m/Y \à\s H:i', strtotime($comentario['data_comentario'])) . '</span>';
    echo '</div>';
    
    // Formulário de resposta (fora das ações, mas dentro do corpo - corrige o bug CSS)
    if (isset($_SESSION['logado'])) {
        echo '<div class="fb-resposta-form" id="' . $form_id . '" style="display: none;">';
        echo '<div class="fb-resposta-avatar">';
        if (!empty($_SESSION['usuario_foto'])) {
            echo '<img src="' . $base_url . '/' . htmlspecialchars($_SESSION['usuario_foto']) . '" alt="Sua foto">';
        } else {
            echo '<span>👤</span>';
        }
        echo '</div>';
        echo '<form action="processa_resposta_comentario.php" method="POST" class="fb-resposta-form-inner">';
        echo '<input type="hidden" name="receita_id" value="' . $receita_id . '">';
        echo '<input type="hidden" name="comentario_pai_id" value="' . $responder_alvo . '">';
        echo '<textarea name="resposta" class="fb-resposta-textarea" placeholder="Escreva uma resposta..." rows="1" required></textarea>';
        echo '<div class="fb-resposta-botoes">';
        echo '<button type="submit" class="fb-btn-responder">Responder</button>';
        echo '<button type="button" class="fb-btn-cancelar btn-cancelar-resposta" data-form-id="' . $form_id . '">Cancelar</button>';
        echo '</div>';
        echo '</form>';
        echo '</div>';
    }
    
    echo '</div>'; // fim fb-resposta-body
    echo '</div>'; // fim fb-comentario-item
}
?>
<title><?php echo htmlspecialchars($receita['titulo']); ?> - GuiaFit</title>

<main class="receita-detalhe-main">
    <!-- Container Principal da Receita -->
    <div class="receita-detalhe-container">
        <div class="receita-header">
            <h1><?php echo htmlspecialchars($receita['titulo']); ?></h1>
            
            <div class="receita-meta">
                <div class="receita-rating">
                    <?php if (isset($_SESSION['logado'])): ?>
                        <form action="processa_avaliacao.php" method="POST" id="form-rating" class="interactive-stars" data-user-rating="<?php echo $avaliacao_utilizador; ?>">
                            <input type="hidden" name="receita_id" value="<?php echo $receita_id; ?>">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <button type="submit" name="nota" value="<?php echo $i; ?>" class="star-btn" title="Avaliar com <?php echo $i; ?> estrela(s)">☆</button>
                            <?php endfor; ?>
                        </form>
                    <?php else: ?>
                        <div class="static-stars">
                            <?php echo gerarEstrelasEstaticas($receita['avaliacao']); ?>
                        </div>
                    <?php endif; ?>
                    <span>(<?php echo number_format($receita['avaliacao'], 1, '.'); ?>)</span>
                </div>

                <p class="receita-author">Por: 
                    <?php if ($receita['autor_tipo'] === 'nutricionista'): ?>
                        <a href="<?php echo $base_url; ?>/app/receitas/perfil_nutricionista.php?id=<?php echo $receita['autor_id']; ?>" class="autor-link" style="color: #4a7c41 !important; text-decoration: none !important; border-bottom: none !important; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                            <?php if (!empty($receita['autor_foto'])): ?>
                                <img src="<?php echo $base_url . '/' . htmlspecialchars($receita['autor_foto']); ?>" alt="Foto de <?php echo htmlspecialchars($receita['autor']); ?>" class="autor-foto-mini" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover; border: 2px solid #4a7c41;">
                            <?php else: ?>
                                <span style="width: 24px; height: 24px; border-radius: 50%; background: #e0e0e0; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; color: #888;">👤</span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($receita['autor']); ?>
                        </a>
                    <?php else: ?>
                        <?php echo htmlspecialchars($receita['autor']); ?>
                    <?php endif; ?>
                </p>

                <?php if (isset($_SESSION['logado'])): ?>
                    <form action="salvar_receita.php" method="POST" class="save-recipe-form">
                        <input type="hidden" name="receita_id" value="<?php echo $receita_id; ?>">
                        <button type="submit" class="btn-save-recipe <?php echo $receita_ja_salva ? 'saved' : ''; ?>">
                            <svg class="save-icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
                            <span><?php echo $receita_ja_salva ? 'Salvo' : 'Salvar'; ?></span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <p class="receita-description"><?php echo htmlspecialchars($receita['descricao']); ?></p>
        </div>

        <div class="receita-imagem-container">
            <img src="<?php echo $base_url . '/' . htmlspecialchars($receita['imagem']); ?>" alt="<?php echo htmlspecialchars($receita['titulo']); ?>">
        </div>

        <div class="receita-conteudo">
            <section class="receita-ingredientes">
                <h2>Ingredientes</h2>
                <div class="receita-ingredientes-lista">
                    <?php echo $receita['ingredientes']; ?>
                </div>
            </section>

            <section class="receita-preparo">
                <h2>Modo de Preparo</h2>
                <div class="preparo-texto">
                    <?php echo $receita['modo_preparo']; ?>
                </div>
            </section>
        </div>
    </div>

    <!-- CONTAINER DOS COMENTÁRIOS -->
    <div class="comentarios-container">
        <section class="comentarios-section">
            <h2>Comentários (<?php echo count($comentarios_principais); ?>)</h2>

            <?php if (isset($_SESSION['logado'])): ?>
                <form action="processa_comentario.php" method="POST" class="comentario-form">
                    <input type="hidden" name="receita_id" value="<?php echo $receita_id; ?>">
                    <div class="comment-input-wrapper">
                        <?php if (!empty($_SESSION['usuario_foto'])): ?>
                            <div class="comentario-avatar-input" style="background-image: url('<?php echo $base_url . '/' . htmlspecialchars($_SESSION['usuario_foto']); ?>'); background-size: cover; background-position: center;"></div>
                        <?php else: ?>
                            <div class="comentario-avatar-input"></div>
                        <?php endif; ?>
                        <textarea name="comentario" class="form-textarea" placeholder="Adicione um comentário..." rows="1" required></textarea>
                        <button type="submit" class="btn-primary comment-send-btn">Comentar</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="login-prompt">Você precisa <a href="<?php echo $base_url; ?>/app/login/login.php">fazer login</a> para deixar um comentário.</p>
            <?php endif; ?>

            <div class="comentarios-lista">
                <?php if (count($comentarios_principais) > 0): ?>
                    <?php $contador = 0; ?>
                    <?php foreach ($comentarios_principais as $comentario): ?>
                        <?php renderizarComentarioUnico($comentario, $base_url, $receita_id, $comentario['id'], false); ?>
                        
                        <!-- Respostas aninhadas (1 camada) -->
                        <?php if (count($comentario['respostas']) > 0): ?>
                            <?php $respostas_visiveis = array_slice($comentario['respostas'], 0, 3); ?>
                            <?php $respostas_ocultas = array_slice($comentario['respostas'], 3); ?>
                            <div class="fb-respostas-container">
                                <?php foreach ($respostas_visiveis as $resposta): ?>
                                    <?php renderizarComentarioUnico($resposta, $base_url, $receita_id, $comentario['id'], true); ?>
                                <?php endforeach; ?>
                                
                                <?php if (count($respostas_ocultas) > 0): ?>
                                    <button type="button" class="fb-ver-mais" data-comentario-id="<?php echo $comentario['id']; ?>">
                                        Ver mais respostas (<?php echo count($respostas_ocultas); ?>)
                                    </button>
                                    <div class="fb-respostas-ocultas" id="respostas-ocultas-<?php echo $comentario['id']; ?>" style="display: none;">
                                        <?php foreach ($respostas_ocultas as $resposta): ?>
                                            <?php renderizarComentarioUnico($resposta, $base_url, $receita_id, $comentario['id'], true); ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-comments-message">Ainda não há comentários. Seja o primeiro a comentar!</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<style>
/* --- COMENTÁRIO ITEM (FACEBOOK) --- */
.fb-comentario-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

/* --- AÇÕES DOS COMENTÁRIOS --- */
.btn-like {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: none;
    border: none;
    color: #888;
    cursor: pointer;
    font-size: 0.85em;
    font-weight: 500;
    padding: 4px 8px;
    border-radius: 15px;
    transition: all 0.3s ease;
}

.btn-like:hover {
    background-color: #f0f7ee;
    color: #4a7c41;
}

.btn-like.curtido {
    color: #4a7c41;
    background-color: #e8f5e9;
}

.like-count-static {
    color: #888;
    font-size: 0.85em;
}

/* Botão responder (link estilo Facebook) */
.fb-responder-acao {
    background: none;
    border: none;
    color: #888;
    cursor: pointer;
    font-size: 0.85em;
    font-weight: 500;
    padding: 4px 8px;
    border-radius: 15px;
    transition: all 0.3s ease;
}

.fb-responder-acao:hover {
    background-color: #f0f0f0;
    color: #333;
}

/* --- FORMULÁRIO DE RESPOSTA ESTILO FACEBOOK --- */
/* IMPORTANTE: começa oculto (display:none). O !important no display
   sobrescrevia o style="display:none" inline e fazia todas as caixas
   de responder aparecerem abertas. Agora o JS controla via inline. */
.fb-resposta-form {
    display: none;
    flex-direction: row;
    align-items: flex-start;
    gap: 10px;
    margin-top: 12px;
    padding: 10px 12px;
    background: #f7f8fa;
    border-radius: 10px;
}

/* Animação de abertura da caixa de resposta */
.fb-resposta-form.fb-resposta-abrindo {
    transform-origin: top left;
    animation: fbRespostaIn 0.32s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes fbRespostaIn {
    from {
        opacity: 0;
        transform: translateY(-8px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Animação de saída da caixa de resposta */
.fb-resposta-form.fb-resposta-fechando {
    transform-origin: top left;
    animation: fbRespostaOut 0.22s ease-in both;
    pointer-events: none;
}

@keyframes fbRespostaOut {
    from {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
    to {
        opacity: 0;
        transform: translateY(-8px) scale(0.97);
    }
}

.fb-resposta-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    background-color: #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    color: #888;
    margin-top: 2px;
}

.fb-resposta-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.fb-resposta-form-inner {
    flex: 1;
    margin: 0;
    padding: 0;
    display: block;
}

.fb-resposta-textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 20px;
    font-family: inherit;
    font-size: 0.9em;
    resize: none;
    outline: none;
    transition: border-color 0.3s;
}

.fb-resposta-textarea:focus {
    border-color: #4a7c41;
}

.fb-resposta-botoes {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 8px;
}

.fb-btn-responder {
    background-color: #4a7c41;
    color: white;
    padding: 6px 16px;
    border: none;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s;
}

.fb-btn-responder:hover {
    background-color: #3a6333;
}

.fb-btn-cancelar {
    background: none;
    border: none;
    color: #888;
    font-size: 0.85em;
    cursor: pointer;
    padding: 6px 10px;
}

.fb-btn-cancelar:hover {
    color: #333;
    text-decoration: underline;
}

/* --- RESPOSTAS ANINHADAS ESTILO FACEBOOK --- */
.fb-respostas-container {
    margin-top: 12px;
    margin-left: 42px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.fb-resposta-bubble {
    background-color: #f0f2f5;
    border-radius: 12px;
    padding: 8px 12px;
    display: inline-block;
    max-width: 100%;
}

.fb-resposta-bubble strong {
    font-size: 0.9em;
    color: #333;
}

.fb-resposta-bubble .nutricionista-tag {
    font-size: 0.7em;
    margin-left: 5px;
}

.fb-resposta-texto {
    font-size: 0.9em;
    color: #333;
    margin: 4px 0 0 0;
    line-height: 1.4;
}

.fb-resposta-acoes {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 4px;
    padding-left: 2px;
}

.fb-resposta-acoes .btn-like {
    font-size: 0.75em;
    padding: 2px 6px;
}

.fb-resposta-data {
    font-size: 0.75em;
    color: #999;
}

.fb-respostas-ocultas {
    flex-direction: column;
    gap: 10px;
}

/* Botão ver mais respostas */
.fb-ver-mais {
    background: none;
    border: none;
    color: #4a7c41;
    font-size: 0.85em;
    font-weight: 600;
    cursor: pointer;
    padding: 4px 0;
    text-align: left;
    margin-left: 42px;
}

.fb-ver-mais:hover {
    color: #2e7d32;
    text-decoration: underline;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ratingForm = document.getElementById('form-rating');
    if (ratingForm) {
        const stars = ratingForm.querySelectorAll('.star-btn');
        let userRating = parseInt(ratingForm.dataset.userRating, 10);

        const updateStars = (rating) => {
            stars.forEach(star => {
                star.innerHTML = parseInt(star.value) <= rating ? '★' : '☆';
            });
        };

        updateStars(userRating);

        stars.forEach(star => {
            star.addEventListener('mouseover', () => {
                updateStars(star.value);
            });

            star.addEventListener('mouseout', () => {
                updateStars(userRating);
            });

            star.addEventListener('click', (e) => {
                let clickedRating = parseInt(e.target.value, 10);
                if (clickedRating === userRating) {
                    e.target.value = 0;
                }
            });
        });
    }

    // --- SISTEMA DE LIKES ---
    const baseUrl = "<?php echo $base_url; ?>";
    document.querySelectorAll('.btn-like').forEach(btn => {
        btn.addEventListener('click', function() {
            const comentarioId = this.dataset.comentarioId;
            const likeCount = this.querySelector('.like-count');

            fetch(baseUrl + '/app/receitas/processa_like_comentario.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'comentario_id=' + comentarioId
            })
            .then(response => response.json())
            .then(data => {
                if (data.sucesso) {
                    this.classList.toggle('curtido', data.curtiu);
                    const svg = this.querySelector('svg');
                    svg.setAttribute('fill', data.curtiu ? 'currentColor' : 'none');
                    likeCount.textContent = data.total_likes;
                }
            })
            .catch(error => {
                console.error('Erro ao curtir:', error);
            });
        });
    });

    // --- SISTEMA DE RESPOSTAS ---
    // Fecha a caixa de resposta com animação de saída e depois esconde
    function fecharFormResposta(form) {
        if (!form) return;
        if (form.classList.contains('fb-resposta-fechando')) return; // já está fechando
        form.classList.remove('fb-resposta-abrindo');
        form.classList.add('fb-resposta-fechando');
        var textarea = form.querySelector('textarea');
        if (textarea) textarea.value = '';
        setTimeout(function () {
            form.classList.remove('fb-resposta-fechando');
            form.style.display = 'none';
        }, 220); // mesmo tempo da animação fbRespostaOut
    }

    document.querySelectorAll('.fb-responder-acao').forEach(btn => {
        btn.addEventListener('click', function() {
            const formId = this.dataset.formId;
            const form = document.getElementById(formId);
            if (form) {
                const abrindo = form.style.display === 'none' || form.style.display === '';
                if (abrindo) {
                    // Se estiver a meio de um fechamento, cancela antes de abrir
                    form.classList.remove('fb-resposta-fechando');
                    form.style.display = 'flex';
                    form.classList.remove('fb-resposta-abrindo');
                    void form.offsetWidth; // força reflow p/ reiniciar a animação
                    form.classList.add('fb-resposta-abrindo');
                    form.querySelector('textarea').focus();
                } else {
                    fecharFormResposta(form);
                }
            }
        });
    });

    document.querySelectorAll('.btn-cancelar-resposta').forEach(btn => {
        btn.addEventListener('click', function() {
            const formId = this.dataset.formId;
            const form = document.getElementById(formId);
            fecharFormResposta(form);
        });
    });

    // --- VER MAIS RESPOSTAS ---
    document.querySelectorAll('.fb-ver-mais').forEach(btn => {
        btn.addEventListener('click', function() {
            const comentarioId = this.dataset.comentarioId;
            const ocultas = document.getElementById('respostas-ocultas-' + comentarioId);
            if (ocultas) {
                if (ocultas.style.display === 'none') {
                    ocultas.style.display = 'flex';
                    this.textContent = 'Ocultar respostas';
                } else {
                    ocultas.style.display = 'none';
                    this.textContent = 'Ver mais respostas';
                }
            }
        });
    });
});
</script>

</body>
</html>