<?php
// ============================================================
// API INTERNA DO CHAT (rota via index.php)
// ------------------------------------------------------------
// Algumas hospedagens (InfinityFree, ProFreeHost, etc.) bloqueiam
// o acesso HTTP direto a arquivos em pastas como app/Chat_IA/
// (devolvendo 403 antes mesmo do PHP rodar). O navegador pede
// este mesmo index.php (que sempre funciona) e o PHP INCLUI o
// arquivo da API do lado do servidor, contornando o bloqueio.
// Uso: /index.php?_api=chat_api&acao=...  ou  /index.php?_api=chat
if (isset($_GET['_api'])) {
    $api = basename($_GET['_api']); // evita path traversal
    $apiFile = __DIR__ . '/app/Chat_IA/' . $api . '.php';
    if (is_file($apiFile)) {
        require_once $apiFile;
        exit;
    }
}

// Inclui o cabeçalho, que já inicia a sessão e define a base URL
include 'app/config/header.php';
// Inclui a conexão com a base de dados
require_once 'app/config/config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- LÓGICA PARA BUSCAR RECEITAS PARA O SLIDER ---
// Busca as 4 receitas com a maior avaliação para destacar no slider (apenas publicadas)
// Verifica se a coluna status existe (defensivo)
$tem_status_home = false;
try {
    $stmt_h = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_h->execute();
    $tem_status_home = (bool) $stmt_h->fetchColumn();
} catch (Exception $e) { $tem_status_home = false; }

$sql_slider = "SELECT id, titulo, imagem FROM receitas";
if ($tem_status_home) {
    $sql_slider .= " WHERE status = 'publicado'";
}
$sql_slider .= " ORDER BY avaliacao DESC LIMIT 4";
$stmt_slider = $conn->prepare($sql_slider);
$stmt_slider->execute();
$slides_receitas = $stmt_slider->fetchAll(PDO::FETCH_ASSOC);


// --- LÓGICA DE FILTRO PARA OS CARDS ---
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

// Monta a query final de busca de receitas para os cards (apenas publicadas)
$sql_cards = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.avaliacao, u.nome AS autor
        FROM receitas r
        JOIN usuarios u ON r.usuario_id = u.id";

if ($tem_status_home) {
    $sql_cards .= " WHERE r.status = 'publicado'";
    if (!empty($sql_where)) {
        $sql_cards .= " AND " . substr($sql_where, 7);
    }
} else {
    $sql_cards .= $sql_where;
}

$sql_cards .= " ORDER BY r.criado_em DESC";

$stmt_cards = $conn->prepare($sql_cards);
$stmt_cards->execute($params);
$receitas = $stmt_cards->fetchAll(PDO::FETCH_ASSOC);

// Lista de todas as opções de preferências disponíveis
$opcoes_preferencias = [
    'Sem Glúten', 'Sem Lactose', 'Vegetariano', 'Sem Oleaginosas',
    'Pouco Carboidrato (Low Carb)', 'Rico em Proteína', 'Baixo Sódio', 'Para Diabéticos',
    'Culinária Rápida (até 30 min)', 'Receitas Económicas', 'Comida Conforto', 'Sobremesas Fit'
];

// Função para converter a nota em estrelas
function gerarEstrelas($avaliacao) {
    if ($avaliacao === null || $avaliacao <= 0) return str_repeat('☆', 5);
    $estrelasCheias = round($avaliacao);
    $estrelasVazias = 5 - $estrelasCheias;
    return str_repeat('★', $estrelasCheias) . str_repeat('☆', $estrelasVazias);
}
?>
<title>GuiaFit Receitas Favoritas</title>

<main>
    <section class="slider-container">
        <div class="slides">
            <?php if (count($slides_receitas) > 0): ?>
                <?php foreach ($slides_receitas as $slide_receita): ?>
                    <!-- O slide agora é um link que envolve a imagem -->
                    <a href="<?php echo $base_url; ?>/app/receitas/exibir_receita.php?id=<?php echo $slide_receita['id']; ?>" class="slide" style="background-image: url('<?php echo $base_url . '/' . htmlspecialchars($slide_receita['imagem']); ?>');">
                        <!-- Não há mais texto aqui dentro -->
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Slides de placeholder caso não haja receitas -->
                <div class="slide" style="background-image: url('https://placehold.co/1200x450/E9967A/333333?text=Salada+Fresca');"></div>
                <div class="slide" style="background-image: url('https://placehold.co/1200x450/8A2BE2/FFFFFF?text=Smoothie+de+Frutas');"></div>
            <?php endif; ?>
        </div>
        <!-- O overlay principal permanece aqui, separado dos slides individuais -->
        <div class="slider-overlay">
            <div class="hero-text">
                <h1>Encontre a Receita Perfeita</h1>
                <p>Milhares de pratos saudáveis e deliciosos para o seu dia a dia.</p>
            </div>
        </div>
        <button class="slider-arrow prev" id="prev-slide">❮</button>
        <button class="slider-arrow next" id="next-slide">❯</button>
        <div class="slider-dots" id="slider-dots"></div>
    </section>

    <section class="cards-section">
        <h2 class="section-title">Receitas</h2>
        
        <div class="filter-controls">
            <a href="index.php" class="filter-btn <?php echo ($filtro_tipo === 'todos' && empty($preferencias_ativas) ? 'active' : ''); ?>">Postagens Gerais</a>
            <?php if (isset($_SESSION['logado'])): ?>
                <a href="index.php?filtro=preferencias" class="filter-btn <?php echo ($filtro_tipo === 'preferencias' ? 'active' : ''); ?>">Minhas Preferências</a>
            <?php endif; ?>
            <button id="toggle-filter-form" class="toggle-filter-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                Filtrar
            </button>
        </div>

        <div id="filter-form-container" class="filter-form-container">
            <form action="index.php" method="GET" class="filter-form">
                <div class="preferencias-grid">
                    <?php foreach ($opcoes_preferencias as $preferencia): ?>
                        <label class="checkbox-container-pref">
                            <?php echo htmlspecialchars($preferencia); ?>
                            <input type="checkbox" name="preferencias[]" value="<?php echo htmlspecialchars($preferencia); ?>" <?php echo in_array($preferencia, $preferencias_ativas) ? 'checked' : ''; ?>>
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
    <!-- O modal do chat IA agora é global e fica no header.php -->
</main>

<script>
    // SCRIPT DO SLIDER E DO FILTRO (COMPLETO)
    document.addEventListener('DOMContentLoaded', () => {
        const sliderContainer = document.querySelector('.slider-container');
        const slides = document.querySelector('.slides');
        const slideElements = document.querySelectorAll('.slide');
        const slideCount = slideElements.length;
        const prevBtn = document.getElementById('prev-slide');
        const nextBtn = document.getElementById('next-slide');
        const dotsContainer = document.getElementById('slider-dots');

        if (slideCount > 0 && slides) {
            const firstClone = slideElements[0].cloneNode(true);
            const lastClone = slideElements[slideCount - 1].cloneNode(true);
            firstClone.id = 'first-clone';
            lastClone.id = 'last-clone';
            slides.appendChild(firstClone);
            slides.insertBefore(lastClone, slideElements[0]);

            const allSlides = document.querySelectorAll('.slide');
            let currentSlide = 1;
            let slideInterval;

            slides.style.transition = 'none';
            slides.style.transform = `translateX(${-currentSlide * 100}%)`;

            setTimeout(() => {
                slides.style.transition = 'transform 0.7s ease-in-out';
            }, 50);

            const moveToNextSlide = () => {
                if (currentSlide >= allSlides.length - 1) return;
                currentSlide++;
                slides.style.transform = `translateX(${-currentSlide * 100}%)`;
                updateDots();
            };

            const moveToPrevSlide = () => {
                if (currentSlide <= 0) return;
                currentSlide--;
                slides.style.transform = `translateX(${-currentSlide * 100}%)`;
                updateDots();
            };
            
            slides.addEventListener('transitionend', () => {
                if (allSlides[currentSlide].id === 'first-clone') {
                    slides.style.transition = 'none';
                    currentSlide = 1;
                    slides.style.transform = `translateX(${-currentSlide * 100}%)`;
                    setTimeout(() => {
                        slides.style.transition = 'transform 0.7s ease-in-out';
                    });
                }
                if (allSlides[currentSlide].id === 'last-clone') {
                    slides.style.transition = 'none';
                    currentSlide = slideCount;
                    slides.style.transform = `translateX(${-currentSlide * 100}%)`;
                    setTimeout(() => {
                        slides.style.transition = 'transform 0.7s ease-in-out';
                    });
                }
            });

            const resetInterval = () => {
                clearInterval(slideInterval);
                slideInterval = setInterval(moveToNextSlide, 5000);
            };

            if(nextBtn && prevBtn) {
                nextBtn.addEventListener('click', () => {
                    moveToNextSlide();
                    resetInterval();
                });

                prevBtn.addEventListener('click', () => {
                    moveToPrevSlide();
                    resetInterval();
                });
            }
            
            const updateDots = () => {
                const dots = document.querySelectorAll('.dot');
                let realIndex = currentSlide - 1;
                if (currentSlide === 0) {
                    realIndex = slideCount - 1;
                } else if (currentSlide === slideCount + 1) {
                    realIndex = 0;
                }
                dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === realIndex);
                });
            };

            if (dotsContainer) {
                for (let i = 0; i < slideCount; i++) {
                    const dot = document.createElement('span');
                    dot.classList.add('dot');
                    dot.addEventListener('click', () => {
                        currentSlide = i + 1;
                        slides.style.transform = `translateX(${-currentSlide * 100}%)`;
                        updateDots();
                        resetInterval();
                    });
                    dotsContainer.appendChild(dot);
                }

                updateDots();
                resetInterval();
            }
        }

        // SCRIPT PARA MOSTRAR/ESCONDER O FORMULÁRIO DE FILTRO
        const toggleBtn = document.getElementById('toggle-filter-form');
        const filterContainer = document.getElementById('filter-form-container');

        if (toggleBtn && filterContainer) {
            toggleBtn.addEventListener('click', () => {
                filterContainer.classList.toggle('active');
            });
        }
    });
    // As funcionalidades do chat IA agora são globais e ficam no header.php
</script>
</body>
</html>
