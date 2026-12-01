<?php
// @session_start() suprime erros se a sessão já foi iniciada.
@session_start();

// --- SOLUÇÃO DEFINITIVA PARA O CAMINHO BASE ---
$serverName = $_SERVER['SERVER_NAME'] ?? '';
$serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
$isLocalEnvironment = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
    || in_array($serverAddr, ['127.0.0.1', '::1'], true);

if ($isLocalEnvironment) {
    define('BASE_PATH', '/project_guia_fit');
} else {
    define('BASE_PATH', '');
}

$base_url = "//" . $_SERVER['HTTP_HOST'] . BASE_PATH;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <link rel="stylesheet" href="<?php echo $base_url; ?>/styles.css?v=4.0" />
    
    <?php if (strpos($_SERVER['REQUEST_URI'], 'perfil.php') !== false): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/perfil.css" />
    <?php endif; ?>

    <?php if (strpos($_SERVER['REQUEST_URI'], 'receitas') !== false): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/app/receitas/nutricionista/receitas.css" />
    <?php endif; ?>

    <?php if (strpos($_SERVER['REQUEST_URI'], 'catalogo.php') !== false): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/app/receitas/catalogo.css" />
    <?php endif; ?>

    <?php if (strpos($_SERVER['REQUEST_URI'], '/app/admin/') !== false): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/app/admin/admin.css" />
    <?php endif; ?>
</head>
<body<?php if (strpos($_SERVER['REQUEST_URI'], 'receitas_salvas.php') !== false): ?> class="rs-page-saved"<?php endif; ?>>
    <header id="site-header">
        <a href="<?php echo $base_url; ?>/index.php" class="logo-link" aria-label="GuiaFit - Página inicial">
            <div class="logo">
                <img src="<?php echo $base_url; ?>/app/assets/main/logo.jpg" alt="GuiaFit Logo" class="logo-image">
                <span class="logo-text">GUIAFIT</span>
            </div>
        </a>

        <form action="<?php echo $base_url; ?>/app/receitas/buscar.php" method="GET" class="search-bar" role="search" id="search-form">
            <input type="text" name="q" id="search-input" placeholder="Buscar pelo título da receita..." autocomplete="off" required>
            <button type="submit" class="search-button" aria-label="Buscar receita">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </button>
            <div class="search-suggestions" id="search-suggestions"></div>
        </form>

        <nav class="main-nav" aria-label="Navegação principal">
            <a href="<?php echo $base_url; ?>/app/receitas/catalogo.php" class="nav-link">Catálogo</a>
            <button type="submit" class="chatAI-button" onclick="openModal()" title="Fale com a IA" aria-label="Abrir chat com a IA">
                <img src="<?php echo $base_url; ?>/app/assets/chatbox_IA/ia_guiafit-removebg-preview.png" alt="IA GuiaFit" class="chatAI-icon">
            </button>
            <?php if (isset($_SESSION['logado']) && $_SESSION['logado'] === true): ?>
                <div class="user-menu-container">
                    <span class="user-name">
                        <?php if (!empty($_SESSION['usuario_foto'])): ?>
                            <img src="<?php echo $base_url . '/' . htmlspecialchars($_SESSION['usuario_foto']); ?>" alt="Foto de perfil" class="user-avatar">
                        <?php else: ?>
                            <span class="user-avatar user-avatar-placeholder">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </span>
                        <?php endif; ?>
                        <span class="user-name-text">Olá, <?php echo htmlspecialchars(explode(' ', $_SESSION['usuario_nome'])[0]); ?></span>
                        <svg class="chevron-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                    <div class="dropdown-menu">
                        <a href="<?php echo $base_url; ?>/app/login/perfil/perfil.php">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            Meu Perfil
                        </a>
                        <a href="<?php echo $base_url; ?>/app/receitas/receitas_salvas.php">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
                            Receitas Salvas
                        </a>
                        <?php
                        if (isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'nutricionista') {
                            echo '<a href="' . $base_url . '/app/receitas/nutricionista/adicionar_receita.php" class="dropdown-nutri">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                Adicionar Receita</a>';
                            echo '<a href="' . $base_url . '/app/receitas/nutricionista/minhas_receitas.php" class="dropdown-nutri">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg>
                                Minhas Receitas</a>';
                        }
                        ?>
                        <?php if (!empty($_SESSION['usuario_admin'])): ?>
                            <a href="<?php echo $base_url; ?>/app/admin/dashboard.php" class="dropdown-admin">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a7 7 0 0 1 4.5 12.4A6 6 0 1 0 12 22a5 5 0 0 0 3.1-8.2A7 7 0 0 1 12 2z"></path><path d="M12 9a3 3 0 1 0 3 3"></path></svg>
                                Administração
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo $base_url; ?>/app/login/logout.php" class="dropdown-logout">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            Sair
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo $base_url; ?>/app/login/login.php" class="login-button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                    Entrar
                </a>
            <?php endif; ?>
        </nav>
    </header>

<!-- ========================================= -->
<!-- MODAL DO CHAT IA — GLOBAL (TODAS AS PÁGINAS) -->
<!-- ========================================= -->
<section>
    <div id="chatModal" class="modal" onclick="closeModalOnBackdrop(event)">
        <div class="modal-content modal-content-chat" onclick="event.stopPropagation()">
            <div class="chat-header">
                <div class="chat-header-info">
                    <div class="chat-avatar">
                        <img src="<?php echo $base_url; ?>/app/assets/chatbox_IA/ia_guiafit-removebg-preview.png" alt="IA GuiaFit">
                    </div>
                    <div>
                        <div class="chat-title">IA GuiaFit</div>
                        <div class="chat-status"><span class="status-dot"></span> Online</div>
                    </div>
                </div>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>

            <!-- ===== VISÃO: HISTÓRICO DE CHATS ===== -->
            <div id="chat-history-view" class="chat-history-view">
                <div class="chat-history-head">
                    <h3 class="chat-history-title">Histórico de conversas</h3>
                    <p class="chat-history-sub">Continue onde parou ou comece uma nova conversa.</p>
                </div>
                <button type="button" class="chat-new-btn" onclick="criarNovaConversa()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    Nova conversa
                </button>
                <div id="chat-history-list" class="chat-history-list">
                    <!-- conversas carregadas via JS -->
                </div>
            </div>

            <!-- ===== VISÃO: CONVERSA (chat) ===== -->
            <div id="chat-conversation-view" class="chat-conversation-view">
                <div id="chat-conversation-header" class="chat-conversation-header">
                    <button type="button" class="chat-back-btn" onclick="voltarAoHistorico(true)" title="Voltar ao histórico">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    </button>
                    <span id="chat-conv-titulo" class="chat-conv-titulo">Nova conversa</span>
                    <span id="chat-conv-acoes"></span>
                </div>
                <div id="chatbox"></div>
                <div class="chat-footer">
                    <input type="file" id="chatImageInput" accept="image/*" style="display:none;" onchange="handleChatImage(event)">
                    <div id="chat-image-preview" class="chat-image-preview" style="display:none;">
                        <span class="chat-preview-img-wrap">
                            <img id="chatImagePreviewImg" src="" alt="Anexo">
                        </span>
                        <span class="chat-preview-info">
                            <strong>Imagem anexada</strong>
                            <small>clique em enviar quando estiver pronto</small>
                        </span>
                        <span class="chat-preview-remove" onclick="removerImagemChat()" title="Remover anexo">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </span>
                    </div>
                    <div class="chat-attach-group">
                        <button type="button" class="chat-attach-btn" onclick="document.getElementById('chatImageInput').click()" title="Anexar imagem">
                            <svg class="chat-clip-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                        </button>
                    </div>
                    <input type="text" id="userInput" placeholder="Digite sua pergunta..." onkeypress="handleKeyPress(event)">
                    <button class="chat-send-btn" onclick="sendMessage()">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    </button>
                </div>
            </div>

            <!-- ===== OVERLAY DE LOGIN (quando não logado) ===== -->
            <div id="chat-login-overlay" class="chat-login-overlay" style="display:none;">
                <div class="chat-login-box">
                    <div class="chat-login-icon">&#128100;</div>
                    <h4>Faça login para continuar</h4>
                    <p>Entre numa conta para criar conversas e salvar todo o seu histórico com a IA GuiaFit.</p>
                    <a href="<?php echo $base_url; ?>/app/login/login.php" class="chat-btn-login-primary">Entrar</a>
                    <a href="<?php echo $base_url; ?>/app/login/TipoCadastro.php" class="chat-btn-login-secondary">Criar conta</a>
                    <button type="button" class="chat-btn-login-close" onclick="fecharLoginOverlay()">Voltar</button>
                </div>
            </div>

            <!-- ===== MODAL DE EXCLUIR CONVERSA ===== -->
            <div id="chat-delete-modal" class="chat-delete-modal" style="display:none;">
                <div class="chat-delete-box">
                    <div class="chat-delete-icon">&#128465;</div>
                    <h4>Excluir conversa?</h4>
                    <p>Esta conversa será excluída permanentemente e não poderá ser recuperada.</p>
                    <div class="chat-delete-botoes">
                        <button type="button" class="chat-delete-cancelar" onclick="fecharModalExcluir()">Cancelar</button>
                        <button type="button" class="chat-delete-confirmar" onclick="confirmarExcluirConversa()">Excluir</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// =========================================
// CHAT IA — FUNCIONALIDADES GLOBAIS
// =========================================
let chatIniciado = false;
let chatConversaAtual = 0;      // id da conversa aberta
let chatNovoVazio = false;      // se conversa recém-criada ainda sem msg do usuário
let chatBase = "<?php echo $base_url; ?>";
let chatApi = chatBase + "/index.php?_api=chat_api";
let chatLogado = <?php echo (isset($_SESSION['logado']) && $_SESSION['logado'] === true) ? 'true' : 'false'; ?>;
// Título generado localmente y pendiente de guardar en la BD (se envía tras la respuesta de la IA)
let chatTituloPendiente = null;

/**
 * fetch().json() seguro para as APIs do chat.
 * - Envia headers típicos de navegador (importante para não ser bloqueado
 *   por proteções anti-bot como a do InfinityFree, que devolvia 403/erro).
 * - Lê a resposta como texto, tenta JSON.parse e loga DIAGNÓSTICO real
 *   (status HTTP + corpo) quando algo falha, em vez de esconder o erro.
 *
 * Uso: chatFetchJson(url, { method, headers, body }).then(json).catch(err)
 */
function chatFetchJson(url, opcoes) {
    opcoes = opcoes || {};
    opcoes.credentials = opcoes.credentials || "same-origin";
    opcoes.headers = opcoes.headers || {};
    // Headers de "requisição AJAX legítima" (alguns hosts filtram por falta deles)
    if (!opcoes.headers["Accept"]) opcoes.headers["Accept"] = "application/json, text/plain, */*; q=0.01";
    if (!opcoes.headers["X-Requested-With"]) opcoes.headers["X-Requested-With"] = "XMLHttpRequest";
    if (!opcoes.headers["Referer"]) opcoes.headers["Referer"] = chatBase + "/index.php";

    return fetch(url, opcoes).then(function (resp) {
        return resp.text().then(function (texto) {
            var corpo = texto ? texto.trim() : "";
            if (!resp.ok) {
                // Status 403/404/500 etc — loga e joga com detalhe
                console.warn("[chat API] HTTP " + resp.status + " em " + url + " -> " + corpo.substring(0, 300));
                throw new Error("HTTP " + resp.status + " ao acessar " + url);
            }
            if (!corpo) return {};
            try {
                return JSON.parse(corpo);
            } catch (e) {
                console.warn("[chat API] resposta não-JSON em " + url + " -> " + corpo.substring(0, 300));
                throw new Error("Resposta não-JSON em " + url);
            }
        });
    }).catch(function (err) {
        // "Failed to fetch" acontece quando o HOST bloqueia a requisição
        // (ex.: hospedagens free que redirecionam para uma página de erro 403),
        // ou quando há CORS/erro de rede. Transforma em mensagem clara.
        if (!err || /Failed to fetch/i.test(String(err && err.message))) {
            var msg = "A hospedagem bloqueou a API do chat (" + url + "). " +
                      "Não é um erro do código — o servidor está negando " +
                      "o acesso ao arquivo PHP (possível bloqueio anti-bot ou CORS).";
            console.error("[chat API] " + msg);
            throw new Error(msg);
        }
        throw err;
    });
}

function openModal() {
    const modal = document.getElementById("chatModal");
    if (!modal) return;
    modal.style.display = "block";
    if (!chatIniciado) {
        chatIniciado = true;
        voltarAoHistorico(true);
    }
    setTimeout(function () {
        const cv = document.getElementById("chat-conversation-view");
        if (cv && cv.style.display !== "none") {
            const input = document.getElementById("userInput");
            if (input) input.focus();
        }
    }, 300);
}

function closeModal() {
    const modal = document.getElementById("chatModal");
    if (modal) modal.style.display = "none";
}

function closeModalOnBackdrop(event) {
    if (event.target === document.getElementById("chatModal")) {
        closeModal();
    }
}

function handleKeyPress(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        sendMessage();
    }
}

function scrollChatToBottom() {
    const chatbox = document.getElementById("chatbox");
    if (chatbox) chatbox.scrollTop = chatbox.scrollHeight;
}

// =========================================
// HISTÓRICO DE CONVERSAS
// =========================================
function voltarAoHistorico(montarLista) {
    // Se houver uma conversa recém-criada e ainda vazia (sem mensagem do usuário), deleta
    if (chatNovoVazio && chatConversaAtual) {
        const idVazio = chatConversaAtual;
        chatFetchJson(chatApi + "&acao=deletar_conversa", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "conversa_id=" + idVazio
        }).catch(function () {});
    }
    chatNovoVazio = false;
    const hv = document.getElementById("chat-history-view");
    const cv = document.getElementById("chat-conversation-view");
    if (hv) hv.style.display = "flex";
    if (cv) cv.style.display = "none";
    chatConversaAtual = 0;
    if (montarLista !== false) carregarHistorico();
}

function carregarHistorico() {
    const lista = document.getElementById("chat-history-list");
    if (!lista) return;
    if (!chatLogado) {
        lista.innerHTML = `
            <div class="chat-history-empty">
                <div class="chat-history-emoji">&#128100;</div>
                <strong>Entre numa conta para salvar seu histórico</strong>
                <p>Faça login para conversar e guardar suas conversas com a IA GuiaFit.</p>
                <a href="${chatBase}/app/login/login.php" class="chat-login-btn">Entrar / Cadastrar</a>
            </div>`;
        document.getElementById("chat-history-title").textContent = "Bem-vindo à IA GuiaFit";
        return;
    }
    lista.innerHTML = '<div class="chat-history-loading"><span class="chat-spinner"></span> Carregando...</div>';
    chatFetchJson(chatApi + "&acao=listar_conversas")
        .then(function (data) {
            const conversas = (data && data.conversas) ? data.conversas : [];
            lista.innerHTML = "";
            if (conversas.length === 0) {
                lista.innerHTML = `
                    <div class="chat-history-empty">
                        <div class="chat-history-emoji">&#128172;</div>
                        <strong>Nenhuma conversa ainda</strong>
                        <p>Comece uma nova conversa com a IA GuiaFit</p>
                    </div>`;
                return;
            }
            conversas.forEach(function (conv) {
                const item = document.createElement("div");
                item.className = "chat-history-item";
                item.innerHTML = `
                    <div class="chat-history-item-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    </div>
                    <div class="chat-history-item-body">
                        <strong class="chat-history-item-title">${escapeHtml(conv.titulo)}</strong>
                        <span class="chat-history-item-date">${formatarData(conv.criado_em)}</span>
                    </div>
                    <span class="chat-history-item-del" title="Excluir">&#128465;</span>`;
                item.querySelector(".chat-history-item-del").addEventListener("click", function (e) {
                    e.stopPropagation();
                    excluirConversa(conv.id, item);
                });
                item.addEventListener("click", function () { abrirConversa(conv.id, conv.titulo); });
                lista.appendChild(item);
            });
        })
        .catch(function () {
            lista.innerHTML = '<div class="chat-history-empty">Erro de conexão. Tente novamente.</div>';
        });
}
function criarNovaConversa() {
    if (!chatLogado) {
        mostrarLoginOverlay();
        return;
    }
    chatFetchJson(chatApi + "&acao=criar_conversa", { method: "POST" })
        .then(function (data) {
            if (data && data.conversa_id) {
                entrarEmConversa(data.conversa_id, data.titulo, true);
                // Boas-vindas do assistente (mensagem fixa, sem usar IA)
                exibirBoasVindas(data.conversa_id);
            } else if (data && data.erro === "banco") {
                alert("Não foi possível criar a conversa. " + ((data && data.detalhe) || "Rode o SQL das tabelas chat_conversas e chat_mensagens."));
            } else {
                alert("Não foi possível criar a conversa. Tente novamente.");
            }
        })
        .catch(function (err) { console.error("[chat] Erro ao criar conversa:", err); alert("Erro ao criar conversa: " + (err && err.message ? err.message : "Tente novamente.")); });
}

// Overlay de login (em vez de alert)
function mostrarLoginOverlay() {
    const ov = document.getElementById("chat-login-overlay");
    if (ov) ov.style.display = "flex";
}
function fecharLoginOverlay() {
    const ov = document.getElementById("chat-login-overlay");
    if (ov) ov.style.display = "none";
}

// Mensagem de boas-vindas do assistente no início de uma nova conversa
function exibirBoasVindas(convId) {
    const boasVindas = "Olá! 👋 Sou a IA GuiaFit.\n\nPosso ajudar com receitas fit, dicas de nutrição, análise de fotos de pratos e muito mais. Como posso te ajudar hoje?";
    const chatbox = document.getElementById("chatbox");
    chatbox.innerHTML = '<div class="chat-msg-bot chat-msg-welcome">' + "<b>IA GuiaFit</b><br>" + escapeHtml(boasVindas) + "</div>";
    scrollChatToBottom();
    // Salva a saudação no histórico (se logado)
    if (chatLogado && convId) {
        salvarMensagem(convId, "bot", boasVindas, "");
    }
}

function abrirConversa(id, titulo) {
    const chatbox = document.getElementById("chatbox");
    chatbox.innerHTML = '<div class="chat-history-loading"><span class="chat-spinner"></span> Carregando...</div>';
    entrarEmConversa(id, titulo, false);
    chatFetchJson(chatApi + "&acao=listar_mensagens&conversa_id=" + id)
        .then(function (data) {
            if (!data.ok || !data.mensagens) { chatbox.innerHTML = ""; return; }
            chatbox.innerHTML = "";
            data.mensagens.forEach(function (msg) {
                if (msg.remetente === "bot") {
                    chatbox.insertAdjacentHTML("beforeend", '<div class="chat-msg-bot">' + renderMarkdown(msg.texto || "") + "</div>");
                } else {
                    let img = "";
                    if (msg.imagem) img = '<img src="' + msg.imagem + '" class="chat-msg-img" alt="Anexo">';
                    chatbox.insertAdjacentHTML("beforeend", '<p class="chat-msg-user"><b>Você</b><span class="chat-user-body">' + img + '<span class="chat-user-text">' + escapeHtml(msg.texto || "") + "</span></span></p>");
                }
            });
            if (data.mensagens.length === 0) {
                document.getElementById("chat-conv-titulo").textContent = "Nova conversa";
            }
            scrollChatToBottom();
        })
        .catch(function () { chatbox.innerHTML = ""; });
}

function entrarEmConversa(id, titulo, nova) {
    chatConversaAtual = id;
    chatNovoVazio = nova;
    document.getElementById("chat-history-view").style.display = "none";
    document.getElementById("chat-conversation-view").style.display = "flex";
    if (titulo) document.getElementById("chat-conv-titulo").textContent = titulo;
    if (nova) document.getElementById("chatbox").innerHTML = "";
    setTimeout(function () {
        const input = document.getElementById("userInput");
        if (input) input.focus();
    }, 150);
}

// Guarda a conversa a ser excluída quando o modal for confirmado
let _excluirConversaId = 0;
let _excluirConversaItem = null;

function excluirConversa(id, item) {
    _excluirConversaId = id;
    _excluirConversaItem = item;
    const modal = document.getElementById("chat-delete-modal");
    if (modal) modal.style.display = "flex";
}

function fecharModalExcluir() {
    const modal = document.getElementById("chat-delete-modal");
    if (modal) modal.style.display = "none";
    _excluirConversaId = 0;
    _excluirConversaItem = null;
}

function confirmarExcluirConversa() {
    const id = _excluirConversaId;
    const item = _excluirConversaItem;
    fecharModalExcluir();
    if (!id) return;
    chatFetchJson(chatApi + "&acao=deletar_conversa", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "conversa_id=" + id
    }).then(function () {
        if (item && item.parentNode) item.parentNode.removeChild(item);
        carregarHistorico();
    }).catch(function (err) { console.error("[chat] Erro ao excluir:", err); });
}

// Fecha o modal de exclusão ao clicar fora da caixa
document.addEventListener("click", function (e) {
    const modal = document.getElementById("chat-delete-modal");
    if (modal && modal.style.display === "flex" && e.target === modal) {
        fecharModalExcluir();
    }
});

function formatarData(iso) {
    if (!iso) return "";
    const d = new Date(iso);
    if (isNaN(d)) return "";
    const fmt = function (x) { return String(x).padStart(2, "0"); };
    const hoje = new Date();
    if (d.toDateString() === hoje.toDateString()) return "Hoje " + fmt(d.getHours()) + ":" + fmt(d.getMinutes());
    return fmt(d.getDate()) + "/" + fmt(d.getMonth() + 1) + "/" + d.getFullYear();
}

function chatApiBase() { return chatApi; }

// Remove marcadores de Markdown para gerar uma versão "plana" (sem códigos visíveis)
function markdownParaTextoPlano(md) {
    return (md || "")
        .replace(/```[\s\S]*?```/g, " [código] ")
        .replace(/`([^`]*)`/g, "$1")
        .replace(/^#{1,6}\s+/gm, "")
        .replace(/^>\s?/gm, "")
        .replace(/^\s*[-*+]\s+/gm, "• ")
        .replace(/^\s*\d+\.\s+/gm, "")
        .replace(/\*\*([^*]+)\*\*/g, "$1")
        .replace(/\*([^*]+)\*/g, "$1")
        .replace(/__([^_]+)__/g, "$1")
        .replace(/~~([^~]+)~~/g, "$1")
        .replace(/^---+$/gm, "————————")
        .replace(/\[([^\]]+)\]\([^)]*\)/g, "$1")
        .trim();
}

// Exibe a resposta da IA com efeito de DIGITAÇÃO, SEM mostrar o código Markdown
function exibirRespostaIA(texto) {
    if (!texto) texto = "";
    const chatbox = document.getElementById("chatbox");
    if (!chatbox) return;

    // Renderiza o HTML final UMA vez (usado no término da animação)
    const htmlFinal = renderMarkdown(texto);
    // Versão de exibição durante a digitação: texto plano (sem marcadores)
    const textoPlano = markdownParaTextoPlano(texto);

    // Cria o balão da IA e o anexa (só ele entra animado; os anteriores ficam intactos)
    const div = document.createElement("div");
    div.className = "chat-msg-bot chat-msg-typing";
    const corpo = document.createElement("div");
    corpo.className = "chat-msg-typewriter";
    div.appendChild(corpo);
    const cursor = document.createElement("span");
    cursor.className = "chat-typing-cursor";
    cursor.textContent = "▍";
    div.appendChild(cursor);
    chatbox.appendChild(div);
    scrollChatToBottom();

    const total = textoPlano.length;
    let i = 0;
    const passo = 3;        // caracteres por tick
    const intervalo = 12;   // ms por tick

    (function tick() {
        i = Math.min(total, i + passo);
        corpo.textContent = textoPlano.slice(0, i);
        scrollChatToBottom();
        if (i < total) {
            setTimeout(tick, intervalo);
        } else {
            // Terminou: aplica o HTML já renderizado (formatado) e remove o cursor
            corpo.classList.remove("chat-msg-typewriter");
            corpo.innerHTML = htmlFinal;
            if (cursor.parentNode) cursor.parentNode.removeChild(cursor);
            div.classList.remove("chat-msg-typing");
            scrollChatToBottom();
        }
    })();
}

// Petición al endpoint PHP de la IA (index.php?_api=chat) leyendo la respuesta como TEXTO.
// Si el HOST responde una página de challenge anti-bot (aes.js / toNumbers / toHex) o un
// 400/403/503, convierte el fallo en un mensaje CLARO para el usuario, en lugar de un
// "JSON inválido" que no explica nada.
function fetchChatIA(formData) {
    return fetch("<?php echo $base_url; ?>/index.php?_api=chat", {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Accept": "application/json, text/plain, */*; q=0.01",
            "X-Requested-With": "XMLHttpRequest",
            "Referer": "<?php echo $base_url; ?>/index.php"
        },
        body: formData
    }).then(function (resp) {
        return resp.text().then(function (texto) {
            const corpo = texto ? texto.trim() : "";
            // Página de challenge/protección del host (InfinityFree usa /aes.js)
            const bloqueadoHost = /aes\.js|toNumbers|toHex|<html/i.test(corpo);
            if (bloqueadoHost) {
                throw new Error("A hospedagem bloqueó esta petición (protección anti-bot). Espera unos segundos e tenta de novo.");
            }
            if (!resp.ok) {
                throw new Error("HTTP " + resp.status + " ao acessar a IA. A hospedagem bloqueó a petición ou o modelo está sobrecargado.");
            }
            if (!corpo) return {};
            try {
                return JSON.parse(corpo);
            } catch (e) {
                throw new Error("Resposta não-JSON da IA. Tente novamente.");
            }
        });
    });
}

function sendMessage() {
    const input = document.getElementById("userInput");
    const chatbox = document.getElementById("chatbox");
    if (!input || !chatbox) return;

    const userText = input.value.trim();
    const temImagem = typeof chatImagemData === "string" && chatImagemData !== "";
    if (!userText && !temImagem) return;
    chatNovoVazio = false; // usuário enviou algo -> conversa deixa de ser "vazia"

    // Mostra a mensagem do usuário (com imagem, se houver)
    let htmlUser = "<p class='chat-msg-user'><b>Você</b>";
    htmlUser += "<span class='chat-user-body'>";
    if (temImagem) {
        htmlUser += "<img src='" + chatImagemData + "' class='chat-msg-img' alt='Anexo'>";
    }
    htmlUser += (userText ? "<span class='chat-user-text'>" + userText + "</span>" : "<em>[imagem enviada]</em>");
    htmlUser += "</span></p>";
    chatbox.insertAdjacentHTML("beforeend", htmlUser);
    const imagemEnviada = chatImagemData; // guarda antes de limpar
    input.value = "";
    removerImagemChat(); // limpa o anexo
    scrollChatToBottom();

    // Salva a mensagem do usuário no histórico (se logado e numa conversa)
    if (chatLogado && chatConversaAtual) {
        salvarMensagem(chatConversaAtual, "user", userText || "[imagem enviada]", imagemEnviada);
        // Gera título com a IA na primeira mensagem do usuário
        const ttlEl = document.getElementById("chat-conv-titulo");
        if (ttlEl && ttlEl.textContent === "Nova conversa" && userText) {
            const convId = chatConversaAtual;
            const primeiraMsg = userText;
            gerarTituloComIA(convId, primeiraMsg, ttlEl);
        }
    }

    const typingIndicator = document.createElement("p");
    typingIndicator.id = "typing-indicator";
    typingIndicator.textContent = "IA está analisando...";
    chatbox.appendChild(typingIndicator);
    scrollChatToBottom();

    // Monta o corpo com FormData (seguro para base64)
    const formData = new FormData();
    if (userText) formData.append("message", userText);
    if (imagemEnviada) formData.append("imagem", imagemEnviada);

    fetchChatIA(formData)
    .then(data => {
        const typing = document.getElementById("typing-indicator");
        if (typing) typing.remove();
        const resp = (data && data.reply) ? data.reply : "Oops, não entendi. Tente novamente.";
        exibirRespostaIA(resp);
        // Salva a resposta da IA no histórico
        if (chatLogado && chatConversaAtual) {
            salvarMensagem(chatConversaAtual, "bot", resp, "");
        }
        // La IA ya respondió: ahora es seguro guardar el título (1 petición, sin ráfaga)
        flushTituloPendiente();
    })
    .catch(error => {
        const typing = document.getElementById("typing-indicator");
        if (typing) typing.remove();
        flushTituloPendiente();
        const msgErro = (error && error.message) ? error.message : "Desculpe, ocorreu um erro ao conectar com a IA. Tente novamente.";
        console.error("[chat] Erro ao conectar com a IA:", error);
        chatbox.insertAdjacentHTML("beforeend", "<p>" + escapeHtml(msgErro) + "</p>");
        scrollChatToBottom();
    });
}

// Salva uma mensagem na conversa atual (via chat_api.php)
function salvarMensagem(convId, remetente, texto, imagem) {
    if (!chatLogado) return;
    const body = new URLSearchParams();
    body.append("conversa_id", convId);
    body.append("remetente", remetente);
    body.append("texto", texto);
    if (imagem) body.append("imagem", imagem);
    chatFetchJson(chatApi + "&acao=salvar_mensagem", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: body.toString()
    }).catch(function (err) { console.error("[chat] Falha ao salvar mensagem:", err); });
}

// Atualiza o título de uma conversa
function atualizarTituloConversa(convId, titulo) {
    if (!chatLogado) return;
    const body = new URLSearchParams();
    body.append("conversa_id", convId);
    body.append("titulo", titulo);
    chatFetchJson(chatApi + "&acao=atualizar_titulo", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: body.toString()
    }).catch(function (err) { console.error("[chat] Falha ao atualizar título:", err); });
}
// Gera un título-resumo da conversa a partir da PRIMEIRA mensagem do usuário.
// (Ya no se llama a la IA: en hosts gratuitos esa ráfaga dispara el anti-bot
//  aes.js. Ahora es local y se guarda tras la respuesta: flushTituloPendiente)
function gerarTituloLocal(primeiraMsg) {
    let t = String(primeiraMsg || "")
        .replace(/[¿¡!?.,;:()\[\]"'“”«»*_~`]/g, " ")
        .replace(/\s+/g, " ")
        .trim();
    if (t.length > 42) t = t.substring(0, 42).trim() + "…";
    if (!t) t = "Nova conversa";
    return t.charAt(0).toUpperCase() + t.slice(1);
}

function gerarTituloComIA(convId, primeiraMsg, elementoTitulo) {
    const titulo = gerarTituloLocal(primeiraMsg);
    if (elementoTitulo) elementoTitulo.textContent = titulo;
    chatTituloPendiente = { convId: convId, titulo: titulo };
}

function flushTituloPendiente() {
    if (chatTituloPendiente) {
        const pend = chatTituloPendiente;
        chatTituloPendiente = null;
        atualizarTituloConversa(pend.convId, pend.titulo);
    }
}
// --- Generación de título (local, sin llamadas extras a la IA) ---
/* La generación de título ahora es local: ver gerarTituloLocal() acima.
   (Esta função antigua llamaba a la IA (_api=chat) y disparaba el anti-bot) */

// ---- Anexo de imagem no chat ----
let chatImagemData = "";

function handleChatImage(event) {
    const file = event.target.files[0];
    if (!file) return;

    // Limite de tamanho (4MB para não estourar o request)
    if (file.size > 4 * 1024 * 1024) {
        alert("Imagem muito grande. Máximo de 4MB.");
        event.target.value = "";
        return;
    }
    if (!file.type.startsWith("image/")) {
        alert("Envie apenas imagens (JPEG, PNG, WEBP...).");
        event.target.value = "";
        return;
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        chatImagemData = e.target.result; // data URI base64
        document.getElementById("chatImagePreviewImg").src = chatImagemData;
        document.getElementById("chat-image-preview").style.display = "inline-flex";
        // Marca o clipe com imagem anexada
        document.querySelector(".chat-attach-btn").classList.add("has-attachment");
    };
    reader.readAsDataURL(file);
    event.target.value = "";
}

function removerImagemChat() {
    chatImagemData = "";
    const prev = document.getElementById("chat-image-preview");
    if (prev) {
        prev.style.display = "none";
        document.getElementById("chatImagePreviewImg").src = "";
    }
    // Remove marcação de imagem anexada do clipe
    document.querySelector(".chat-attach-btn")?.classList.remove("has-attachment");
}

// Escape de HTML para montar as mensagens com segurança
function escapeHtml(txt) {
    const div = document.createElement("div");
    div.textContent = txt;
    return div.innerHTML;
}

// Renderiza Markdown simples em HTML (negrito, itálico, títulos, listas, código)
function renderMarkdown(md) {
    let h = escapeHtml(md);

    // Títulos (antes de outras coisas)
    h = h.replace(/^### (.*)$/gm, "<h3>$1</h3>");
    h = h.replace(/^## (.*)$/gm, "<h2>$1</h2>");
    h = h.replace(/^# (.*)$/gm, "<h1>$1</h1>");

    // Listas não ordenadas
    h = h.replace(/^[-*] (.*)$/gm, "<li>$1</li>");
// Listas ordenadas
    h = h.replace(/^\d+\. (.*)$/gm, "<li>$1</li>");

    // Blockquote
    h = h.replace(/^&gt; (.*)$/gm, "<blockquote>$1</blockquote>");

    // Separador horizontal
    h = h.replace(/^---$/gm, "<hr>");

    // Linhas em branco viram quebras
    h = h.replace(/\n{2,}/g, "<br>");

    // Código inline
    h = h.replace(/`([^`]+)`/g, "<code>$1</code>");

    // Negrito
    h = h.replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
    h = h.replace(/__([^_]+)__/g, "<strong>$1</strong>");

    // Itálico
    h = h.replace(/(^|[^*])\*([^*]+)\*/g, "$1<em>$2</em>");
    h = h.replace(/(^|[^_])_([^_]+)_/g, "$1<em>$2</em>");

    // Quebras de linha simples (para não colapsar)
    h = h.replace(/\n/g, "<br>");

    // Agrupa <li> consecutivos dentro de <ul>, ignorando <br> entre itens
    h = h.replace(/(<li>.*?<\/li>)(?:<br>)+(?=<li>)/g, "$1");
    h = h.replace(/((?:<li>.*?<\/li>)(?!<\/ul>))/g, "$1");
    h = h.replace(/((?:<li>.*?<\/li>\n?)+)/g, "<ul>\n$1</ul>");

    return h;
}

// =========================================
// HEADER FIXO — EFEITO DE ENCOLHIMENTO AO ROLAR
// =========================================
(function() {
    const header = document.getElementById("site-header");
    if (!header) return;

    function handleScroll() {
        const currentScrollY = window.scrollY;
        if (currentScrollY > 10) {
            header.classList.add("header-scrolled");
        } else {
            header.classList.remove("header-scrolled");
        }
    }

    window.addEventListener("scroll", handleScroll, { passive: true });
    handleScroll();
})();

// =========================================
// PESQUISA APRIMORADA — SUGESTÕES EM TEMPO REAL
// =========================================
(function() {
    const searchInput = document.getElementById("search-input");
    const suggestionsBox = document.getElementById("search-suggestions");
    if (!searchInput || !suggestionsBox) return;

    const baseUrl = "<?php echo $base_url; ?>";
    let debounceTimer = null;
    let currentRequest = null;

    function fecharSugestoes() {
        suggestionsBox.classList.remove("active");
        suggestionsBox.innerHTML = "";
    }

    function mostrarSugestoes(receitas) {
        if (!receitas || receitas.length === 0) {
            suggestionsBox.innerHTML = '<div class="suggestion-empty">Nenhuma receita encontrada</div>';
            suggestionsBox.classList.add("active");
            return;
        }

        let html = "";
        receitas.forEach(receita => {
            html += `
                <a href="${receita.url}" class="suggestion-item">
                    <img src="${receita.imagem}" alt="${receita.titulo}" class="suggestion-img" onerror="this.src='https://placehold.co/50x50/cccccc/ffffff?text=Sem+Imagem'">
                    <div class="suggestion-info">
                        <div class="suggestion-title">${receita.titulo}</div>
                        <div class="suggestion-desc">${receita.descricao}</div>
                        <div class="suggestion-rating">
                            <span class="suggestion-stars">${receita.estrelas}</span>
                            <span class="suggestion-score">(${receita.avaliacao})</span>
                        </div>
                    </div>
                </a>
            `;
        });

        suggestionsBox.innerHTML = html;
        suggestionsBox.classList.add("active");
    }

    searchInput.addEventListener("input", function() {
        const termo = this.value.trim();

        if (termo.length < 2) {
            fecharSugestoes();
            return;
        }

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            if (currentRequest) {
                currentRequest.abort();
            }

            currentRequest = new XMLHttpRequest();
            currentRequest.open("GET", baseUrl + "/app/receitas/buscar_sugestoes.php?q=" + encodeURIComponent(termo));
            currentRequest.onload = function() {
                if (this.status === 200) {
                    try {
                        const receitas = JSON.parse(this.responseText);
                        mostrarSugestoes(receitas);
                    } catch (e) {
                        fecharSugestoes();
                    }
                }
            };
            currentRequest.onerror = function() {
                fecharSugestoes();
            };
            currentRequest.send();
        }, 300);
    });

    // Fecha ao clicar fora
    document.addEventListener("click", function(e) {
        if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
            fecharSugestoes();
        }
    });

    // Fecha com ESC
    document.addEventListener("keydown", function(e) {
        if (e.key === "Escape") {
            fecharSugestoes();
        }
    });
})();
</script>