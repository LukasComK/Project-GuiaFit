<?php
// --- CORREÇÃO DE CAMINHO ---
$root = dirname(__DIR__, 3);

// Inclui o cabeçalho e a conexão usando o caminho absoluto
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

// Proteção: Garante que o utilizador é um nutricionista autenticado
if (!isset($_SESSION['logado']) || $_SESSION['usuario_tipo'] !== 'nutricionista') {
    exit('Acesso restrito.');
}

// Valida o ID da receita
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    exit('ID de receita inválido.');
}
$receita_id = $_GET['id'];
$nutricionista_id = $_SESSION['usuario_id'];

// Busca os dados da receita para preencher o formulário
$sql = "SELECT * FROM receitas WHERE id = ? AND usuario_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$receita_id, $nutricionista_id]);
$receita = $stmt->fetch(PDO::FETCH_ASSOC);

// Se a receita não existir ou não pertencer a este nutricionista, redireciona
if (!$receita) {
    exit('Receita não encontrada ou não tem permissão para a editar.');
}

// Guarda status e motivo (colunas podem não existir)
$status_rec = $receita['status'] ?? null;
$motivo_rec = $receita['motivo_recusa'] ?? null;

// Lista de preferências
$opcoes_preferencias = [
    'Sem Glúten',
    'Sem Lactose',
    'Vegetariano',
    'Sem Oleaginosas',
    'Pouco Carboidrato (Low Carb)',
    'Rico em Proteína',
    'Baixo Sódio',
    'Para Diabéticos',
    'Culinária Rápida (até 30 min)',
    'Receitas Económicas',
    'Comida Conforto',
    'Sobremesas Fit'
];

// Converte as preferências guardadas num array
$preferencias_salvas = !empty($receita['preferencias']) ? explode(',', $receita['preferencias']) : [];

// Mapa de ícones SVG (Lucide) para cada preferência
$icones_preferencias = [
    'Sem Glúten' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line><line x1="12" y1="2" x2="12" y2="6"></line><line x1="12" y1="18" x2="12" y2="22"></line><path d="M10 12h4"></path></svg>',
    'Sem Lactose' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2h8"></path><path d="M9 2v2.789a4 4 0 0 1-.672 2.219l-.656.984A4 4 0 0 0 7 10.212V20a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-9.789a4 4 0 0 0-.672-2.219l-.656-.984A4 4 0 0 1 15 4.789V2"></path><circle cx="12" cy="13" r="3"></circle></svg>',
    'Vegetariano' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"></path><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"></path></svg>',
    'Sem Oleaginosas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8L6 5L10 5L13 8L9 12H6L3 8Z"></path><path d="M13 8l3-3 4 0 3 3-3 4-4 0-3-4z"></path><path d="M9 12v3a3 3 0 0 0 6 0v-3"></path><path d="M12 15v6"></path></svg>',
    'Pouco Carboidrato (Low Carb)' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 8h10"></path><path d="M7 12h10"></path><path d="M7 16h6"></path><path d="M3 3h18v18H3z"></path></svg>',
    'Rico em Proteína' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 6.5L17.5 17.5"></path><path d="M6.5 17.5L17.5 6.5"></path><circle cx="12" cy="12" r="10"></circle></svg>',
    'Baixo Sódio' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="8" width="20" height="8" rx="2"></rect><circle cx="7" cy="12" r="1" fill="currentColor"></circle><circle cx="12" cy="12" r="1" fill="currentColor"></circle><circle cx="17" cy="12" r="1" fill="currentColor"></circle></svg>',
    'Para Diabéticos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"></path><path d="M9 17a3 3 0 0 0 3 3"></path></svg>',
    'Culinária Rápida (até 30 min)' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',
    'Receitas Económicas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>',
    'Comida Conforto' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"></path><path d="M5 7v10a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V7"></path><path d="M9 2l-1 5"></path><path d="M14 2l1 5"></path><path d="M2 17h20"></path></svg>',
    'Sobremesas Fit' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21c0-6 4-10 8-10s8 4 8 10"></path><circle cx="12" cy="8" r="4"></circle><line x1="12" y1="1" x2="12" y2="3"></line></svg>'
];

// Ícones SVG da interface (substituem TODOS os emojis)
$ui = [
    'publicar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>',
    'info' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
    'nome' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>',
    'descricao' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>',
    'tags' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2H2v10l9.29 9.29a1 1 0 0 0 1.42 0l8.58-8.58a1 1 0 0 0 0-1.42Z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>',
    'ingredientes' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>',
    'preparo' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 17 2 2 4-4"></path><path d="m3 7 2 2 4-4"></path><line x1="13" y1="6" x2="21" y2="6"></line><line x1="13" y1="12" x2="21" y2="12"></line><line x1="13" y1="18" x2="21" y2="18"></line></svg>',
    'camera' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>',
    'seta_esq' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
    'seta_dir' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>',
    'foguete' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"></path><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path></svg>'
];

// Lógica para exibir mensagens de erro
$mensagem_erro_geral = '';
$mensagem_erro_imagem = '';
if (isset($_GET['erro'])) {
    switch ($_GET['erro']) {
        case 'arquivo_grande':
            $mensagem_erro_imagem = 'O ficheiro é muito grande. O tamanho máximo permitido é 25MB.';
            break;
        case 'tipo_invalido':
            $mensagem_erro_imagem = 'Tipo de ficheiro inválido. Por favor, envie apenas imagens JPG, JPEG ou PNG.';
            break;
        case 'upload_falhou':
            $mensagem_erro_imagem = 'Ocorreu um erro ao enviar a sua imagem. Tente novamente.';
            break;
        case 'sem_arquivo':
            $mensagem_erro_imagem = 'Nenhum ficheiro foi selecionado. Por favor, escolha uma imagem.';
            break;
        case 'campos_vazios':
            $mensagem_erro_geral = 'Por favor, preencha todos os campos obrigatórios.';
            break;
    }
}
?>
<title>Editar Receita - GuiaFit</title>
<link rel="stylesheet" href="<?php echo $base_url; ?>/app/receitas/nutricionista/adicionar_receita.css">

<main class="rf-body">
    <div class="rf-container">
        <div class="rf-card">
            <!-- Cabeçalho -->
            <div class="rf-header">
                <span class="rf-icon rf-icon-svg"><?php echo $ui['publicar']; ?></span>
                <h1>Editar Receita</h1>
                <p>Altere os dados abaixo para atualizar sua receita na comunidade GuiaFit.</p>
            </div>

            <?php if (!empty($mensagem_erro_geral)): ?>
                <p class="rf-error"><?php echo $mensagem_erro_geral; ?></p>
            <?php endif; ?>

            <!-- Barra de progresso -->
            <div class="rf-progress">
                <div class="rf-progress-fill" id="progressFill"></div>
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="rf-step-indicator <?php echo $i === 1 ? 'active' : ''; ?>" data-step="<?php echo $i; ?>">
                        <div class="rf-step-circle">
                            <span class="rf-step-number"><?php echo $i; ?></span>
                            <span class="rf-step-check">&#10003;</span>
                        </div>
                        <span class="rf-step-label">
                            <?php
                            if ($i === 1) echo 'Informações';
                            elseif ($i === 2) echo 'Categorias';
                            else echo 'Preparo e Foto';
                            ?>
                        </span>
                    </div>
                <?php endfor; ?>
            </div>

            <?php if ($status_rec === 'recusado'): ?>
                <?php if (!empty($motivo_rec)): ?>
                    <div style="background:#fdeeee; border:1px solid #f6d3d3; color:#c0392b; padding:16px 18px; border-radius:12px; margin-bottom:20px; font-size:0.95em; line-height:1.5;">
                        <strong style="display:block; margin-bottom:6px;">&#9888;&#65039; Esta receita foi recusada.</strong>
                        <strong>Motivo:</strong> <?php echo htmlspecialchars($motivo_rec); ?>
                    </div>
                <?php else: ?>
                    <div style="background:#fdeeee; border:1px solid #f6d3d3; color:#c0392b; padding:16px 18px; border-radius:12px; margin-bottom:20px; font-size:0.95em;">
                        <strong>&#9888;&#65039; Esta receita foi recusada.</strong> Após editar e salvar, ela voltará para análise da administração.
                    </div>
                <?php endif; ?>
            <?php elseif ($status_rec === 'analisando'): ?>
                <div style="background:#fff8e1; border:1px solid #f0e0a0; color:#8a6d1a; padding:14px 18px; border-radius:12px; margin-bottom:20px; font-size:0.93em;">
                    <strong>&#128221; Esta receita está em análise.</strong> Ao salvar alterações, ela continuará aguardando aprovação da administração.
                </div>
            <?php endif; ?>

            <form action="processa_edicao_receita.php" method="POST" enctype="multipart/form-data" class="receitas-form" id="rfForm">
                <!-- Input oculto para enviar o ID da receita -->
                <input type="hidden" name="receita_id" value="<?php echo $receita['id']; ?>">

                <!-- ============ ETAPA 1 ============ -->
                <div class="rf-step-panel active" data-panel="1">
                    <h2 class="rf-step-title">
                        <span class="rf-title-icon"><?php echo $ui['info']; ?></span>
                        Informações da Receita
                    </h2>
                    <p class="rf-step-desc">Edite o nome e a breve descrição da sua receita.</p>

                    <div class="rf-field">
                        <label for="titulo">
                            <span class="rf-lbl-icon"><?php echo $ui['nome']; ?></span>
                            Nome da Receita *
                        </label>
                        <input type="text" id="titulo" name="titulo" class="rf-input" placeholder="Ex: Salmão ao Molho de Maracujá" value="<?php echo htmlspecialchars($receita['titulo']); ?>" required maxlength="255">
                        <span class="rf-counter" id="counterTitulo"><?php echo mb_strlen($receita['titulo']); ?>/255</span>
                    </div>

                    <div class="rf-field">
                        <label for="descricao">
                            <span class="rf-lbl-icon"><?php echo $ui['descricao']; ?></span>
                            Descrição Curta
                        </label>
                        <textarea id="descricao" name="descricao" class="rf-textarea" placeholder="Uma breve descrição que chame a atenção..."><?php echo htmlspecialchars($receita['descricao']); ?></textarea>
                        <span class="rf-counter" id="counterDescricao"><?php echo mb_strlen($receita['descricao']); ?>/500</span>
                    </div>

                    <div class="rf-buttons">
                        <div></div>
                        <button type="button" class="rf-btn rf-btn-next" onclick="nextStep()">
                            Próximo
                            <span class="rf-btn-icon"><?php echo $ui['seta_dir']; ?></span>
                        </button>
                    </div>
                </div>

                <!-- ============ ETAPA 2 ============ -->
                <div class="rf-step-panel" data-panel="2">
                    <h2 class="rf-step-title">
                        <span class="rf-title-icon"><?php echo $ui['tags']; ?></span>
                        Categorias e Ingredientes
                    </h2>
                    <p class="rf-step-desc">Selecione as categorias e liste os ingredientes, um por linha.</p>

                    <div class="rf-field">
                        <label>
                            <span class="rf-lbl-icon"><?php echo $ui['tags']; ?></span>
                            Categorias da Receita
                        </label>
                        <div class="rf-chips">
                            <?php foreach ($opcoes_preferencias as $preferencia): ?>
                                <label class="rf-chip">
                                    <input type="checkbox" name="preferencias[]" value="<?php echo htmlspecialchars($preferencia); ?>" <?php echo in_array($preferencia, $preferencias_salvas) ? 'checked' : ''; ?>>
                                    <span class="rf-chip-content">
                                        <span class="rf-chip-icon"><?php echo $icones_preferencias[$preferencia]; ?></span>
                                        <span><?php echo htmlspecialchars($preferencia); ?></span>
                                        <span class="rf-chip-check">&#10003;</span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="rf-field">
                        <label for="ingredientes">
                            <span class="rf-lbl-icon"><?php echo $ui['ingredientes']; ?></span>
                            Ingredientes *
                        </label>
                        <!-- Editor rico (TinyMCE) inicializado sobre este textarea -->
                        <!-- Sem display:none: se o TinyMCE falhar, a caixa de texto segue visível (fallback) -->
                        <textarea id="ingredientes" name="ingredientes" class="rf-textarea rf-editor-target" required
                                  placeholder="Ex: 1/2 xícara de aveia em flocos, 1 xícara de água..."><?php echo htmlspecialchars($receita['ingredientes']); ?></textarea>
                        <span class="rf-counter" id="counterIngredientes"><?php echo mb_strlen($receita['ingredientes']); ?>/1000</span>
                    </div>

                    <div class="rf-buttons">
                        <button type="button" class="rf-btn rf-btn-prev" onclick="prevStep()">
                            <span class="rf-btn-icon"><?php echo $ui['seta_esq']; ?></span>
                            Voltar
                        </button>
                        <button type="button" class="rf-btn rf-btn-next" onclick="nextStep()">
                            Próximo
                            <span class="rf-btn-icon"><?php echo $ui['seta_dir']; ?></span>
                        </button>
                    </div>
                </div>

                <!-- ============ ETAPA 3 ============ -->
                <div class="rf-step-panel" data-panel="3">
                    <h2 class="rf-step-title">
                        <span class="rf-title-icon"><?php echo $ui['preparo']; ?></span>
                        Modo de Preparo e Foto
                    </h2>
                    <p class="rf-step-desc">Descreva o passo a passo e, se quiser, troque a foto da receita.</p>

                    <div class="rf-field">
                        <label for="modo_preparo">
                            <span class="rf-lbl-icon"><?php echo $ui['preparo']; ?></span>
                            Modo de Preparo *
                        </label>
                        <!-- Editor rico (TinyMCE) inicializado sobre este textarea -->
                        <!-- Sem display:none: se o TinyMCE falhar, a caixa de texto segue visível (fallback) -->
                        <textarea id="modo_preparo" name="modo_preparo" class="rf-textarea rf-editor-target" required
                                  placeholder="Descreva o passo a passo do preparo..."><?php echo htmlspecialchars($receita['modo_preparo']); ?></textarea>
                        <span class="rf-counter" id="counterPreparo"><?php echo mb_strlen($receita['modo_preparo']); ?>/2000</span>
                    </div>

                    <div class="rf-field">
                        <label>
                            <span class="rf-lbl-icon"><?php echo $ui['camera']; ?></span>
                            Foto da Receita
                        </label>
                        
                        <!-- Se já existe imagem, mostra a atual -->
                        <?php if (!empty($receita['imagem'])): ?>
                            <div class="rf-preview-container visible" id="previewContainer" style="display:block;">
                                <div class="rf-preview-wrapper" onclick="document.getElementById('imagem').click()">
                                    <img id="previewImg" src="<?php echo $base_url . '/' . htmlspecialchars($receita['imagem']); ?>" alt="Imagem atual">
                                    <span class="rf-preview-name" id="previewName">Imagem atual</span>
                                    <span class="rf-preview-change" onclick="event.stopPropagation(); document.getElementById('imagem').click()">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
                                        Trocar foto
                                    </span>
                                </div>
                            </div>
                            <div class="rf-upload-zone" id="uploadZone" style="display:none;" onclick="document.getElementById('imagem').click()">
                                <span class="rf-upload-icon"><?php echo $ui['camera']; ?></span>
                                <h3>Arraste sua foto aqui</h3>
                                <p>ou clique para selecionar um arquivo</p>
                                <span class="rf-upload-btn">Escolher arquivo</span>
                            </div>
                        <?php else: ?>
                            <div class="rf-upload-zone" id="uploadZone" onclick="document.getElementById('imagem').click()">
                                <span class="rf-upload-icon"><?php echo $ui['camera']; ?></span>
                                <h3>Arraste sua foto aqui</h3>
                                <p>ou clique para selecionar um arquivo</p>
                                <span class="rf-upload-btn">Escolher arquivo</span>
                            </div>
                            <div class="rf-preview-container" id="previewContainer">
                                <div class="rf-preview-wrapper" onclick="document.getElementById('imagem').click()">
                                    <img id="previewImg" src="" alt="Preview da imagem">
                                    <span class="rf-preview-name" id="previewName"></span>
                                    <span class="rf-preview-change" onclick="event.stopPropagation(); document.getElementById('imagem').click()">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
                                        Trocar foto
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <input type="file" id="imagem" name="imagem" class="rf-file-input" accept="image/jpeg, image/png" onchange="previewImage(event)">

                        <?php if (!empty($mensagem_erro_imagem)): ?>
                            <p class="rf-error"><?php echo $mensagem_erro_imagem; ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="rf-buttons">
                        <button type="button" class="rf-btn rf-btn-prev" onclick="prevStep()">
                            <span class="rf-btn-icon"><?php echo $ui['seta_esq']; ?></span>
                            Voltar
                        </button>
                        <button type="submit" class="rf-btn rf-btn-publish" id="submitBtn">
                            <span class="rf-btn-icon"><?php echo $ui['foguete']; ?></span>
                            Salvar Alterações
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>
</main>

<script>
// =========================================
// NAVEGAÇÃO ENTRE ETAPAS
// =========================================
let passoAtual = 1;
const totalPassos = 3;

function nextStep() {
    if (!validarPasso(passoAtual)) return;

    const painelAtual = document.querySelector(`.rf-step-panel[data-panel="${passoAtual}"]`);
    const proximoPainel = document.querySelector(`.rf-step-panel[data-panel="${passoAtual + 1}"]`);

    if (!proximoPainel) return;

    painelAtual.classList.remove('active');
    proximoPainel.classList.add('active');
    proximoPainel.classList.remove('slide-right');

    passoAtual++;
    atualizarProgresso();
    document.querySelector('.rf-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function prevStep() {
    if (passoAtual <= 1) return;

    const painelAtual = document.querySelector(`.rf-step-panel[data-panel="${passoAtual}"]`);
    const passoAnterior = document.querySelector(`.rf-step-panel[data-panel="${passoAtual - 1}"]`);

    if (!passoAnterior) return;

    painelAtual.classList.remove('active');
    passoAnterior.classList.add('active', 'slide-right');

    passoAtual--;
    atualizarProgresso();
    document.querySelector('.rf-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function validarPasso(passo) {
    const painel = document.querySelector(`.rf-step-panel[data-panel="${passo}"]`);
    const camposObrigatorios = painel.querySelectorAll('input[required], textarea[required]');

    for (const campo of camposObrigatorios) {
        if (!campo.value.trim()) {
            campo.style.borderColor = '#d9534f';
            campo.style.animation = 'rfShake 0.5s ease';
            campo.addEventListener('animationend', () => campo.style.animation = '', { once: true });

            let erroExistente = campo.parentElement.querySelector('.rf-field-error');
            if (!erroExistente) {
                const erro = document.createElement('p');
                erro.className = 'rf-field-error';
                erro.textContent = 'Este campo é obrigatório.';
                erro.style.cssText = 'color:#d9534f;font-size:0.85em;margin-top:6px;animation:rfShake 0.5s ease;';
                campo.parentElement.appendChild(erro);
                setTimeout(() => erro.remove(), 3000);
            }

            campo.focus();
            return false;
        }
        campo.style.borderColor = '';
    }
    return true;
}

function atualizarProgresso() {
    document.querySelectorAll('.rf-step-indicator').forEach((indicator) => {
        const step = parseInt(indicator.dataset.step);
        indicator.classList.remove('active', 'done');

        if (step === passoAtual) {
            indicator.classList.add('active');
        } else if (step < passoAtual) {
            indicator.classList.add('done');
        }
    });

    const progressFill = document.getElementById('progressFill');
    const percentual = ((passoAtual - 1) / (totalPassos - 1)) * 100;
    progressFill.style.width = percentual + '%';
}

// Clicar nos indicadores concluídos para voltar
document.querySelectorAll('.rf-step-indicator').forEach((indicator) => {
    indicator.addEventListener('click', () => {
        const step = parseInt(indicator.dataset.step);
        if (step < passoAtual) {
            const painelAtual = document.querySelector(`.rf-step-panel[data-panel="${passoAtual}"]`);
            const painelAlvo = document.querySelector(`.rf-step-panel[data-panel="${step}"]`);

            painelAtual.classList.remove('active');
            painelAlvo.classList.add('active', 'slide-right');
            passoAtual = step;
            atualizarProgresso();
            document.querySelector('.rf-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// =========================================
// CONTADORES DE CARACTERES
// =========================================
function setupCounter(inputId, counterId, maxLength) {
    const input = document.getElementById(inputId);
    const counter = document.getElementById(counterId);

    if (!input || !counter) return;

    const update = () => {
        let length;

        if (input.classList.contains('rf-editor-target')) {
            // Campos com editor rico: conta o TEXTO VISÍVEL (ignora tags HTML)
            const temporario = document.createElement('div');
            temporario.innerHTML = input.value;
            length = (temporario.textContent || '').length;
        } else {
            // Campos simples: comportamento original (com truncamento)
            length = input.value.length;
            if (length >= maxLength) {
                input.value = input.value.substring(0, maxLength);
                length = maxLength;
            }
        }

        counter.textContent = `${length}/${maxLength}`;
        counter.classList.remove('warning', 'limit');
        if (length > maxLength * 0.8) counter.classList.add('warning');
        if (length >= maxLength) counter.classList.add('limit');
    };

    input.addEventListener('input', update);
    update();
}

setupCounter('titulo', 'counterTitulo', 255);
setupCounter('descricao', 'counterDescricao', 500);
setupCounter('ingredientes', 'counterIngredientes', 1000);
setupCounter('modo_preparo', 'counterPreparo', 2000);

// =========================================
// PREVIEW DA IMAGEM
// =========================================
function previewImage(event) {
    const file = event.target.files[0];
    if (!file) return;

    const previewContainer = document.getElementById('previewContainer');
    const previewImg = document.getElementById('previewImg');
    const previewName = document.getElementById('previewName');
    const uploadZone = document.getElementById('uploadZone');

    const maxSize = 25 * 1024 * 1024;
    if (file.size > maxSize) {
        alert('O arquivo é muito grande! O tamanho máximo é 25MB.');
        event.target.value = '';
        return;
    }

    const allowedTypes = ['image/jpeg', 'image/png'];
    if (!allowedTypes.includes(file.type)) {
        alert('Tipo de arquivo inválido. Use apenas JPG, JPEG ou PNG.');
        event.target.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = (e) => {
        previewImg.src = e.target.result;
        previewName.textContent = file.name;
        previewContainer.classList.add('visible');
        previewContainer.style.display = 'block';
        uploadZone.style.display = 'none';
    };
    reader.readAsDataURL(file);
}

// =========================================
// DRAG AND DROP PARA O UPLOAD
// =========================================
const uploadZoneEl = document.getElementById('uploadZone');
const fileInput = document.getElementById('imagem');

if (uploadZoneEl && fileInput) {
    ['dragenter', 'dragover'].forEach(eventName => {
        uploadZoneEl.addEventListener(eventName, (e) => {
            e.preventDefault();
            uploadZoneEl.classList.add('dragging');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadZoneEl.addEventListener(eventName, (e) => {
            e.preventDefault();
            uploadZoneEl.classList.remove('dragging');
        });
    });

    uploadZoneEl.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            previewImage({ target: fileInput });
        }
    });
}

// =========================================
// VALIDAÇÃO ANTES DE ENVIAR
// =========================================
document.getElementById('rfForm').addEventListener('submit', (e) => {
    let primeiroInvalido = 0;

    for (let i = 1; i <= 3; i++) {
        const painel = document.querySelector(`.rf-step-panel[data-panel="${i}"]`);
        const obrigatorios = painel.querySelectorAll('input[required], textarea[required]');
        let invalido = false;

        for (const campo of obrigatorios) {
            if (!campo.value.trim()) {
                invalido = true;
                break;
            }
        }

        if (invalido) {
            primeiroInvalido = i;
            break;
        }
    }

    if (primeiroInvalido) {
        e.preventDefault();

        const painelAtual = document.querySelector(`.rf-step-panel[data-panel="${passoAtual}"]`);
        const painelAlvo = document.querySelector(`.rf-step-panel[data-panel="${primeiroInvalido}"]`);
        painelAtual.classList.remove('active');
        painelAlvo.classList.add('active');
        passoAtual = primeiroInvalido;
        atualizarProgresso();
        document.querySelector('.rf-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
        validarPasso(primeiroInvalido);
        return;
    }

    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = 'Salvando...';
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.8';
    }
});

// Inicializa a barra de progresso
atualizarProgresso();
</script>
<script src="<?php echo $base_url; ?>/app/assets/vendor/tinymce/tinymce.min.js" referrerpolicy="origin"></script>
<script src="<?php echo $base_url; ?>/app/assets/js/editor_rico.js"></script>

</body>
</html>
