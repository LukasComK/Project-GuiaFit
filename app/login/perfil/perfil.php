<?php
// Inclui o cabeçalho e a conexão
include '../../config/header.php';
require_once '../../config/config.php';

// Verificação de segurança
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: ../login.php?erro=naologado");
    exit();
}

// Busca de dados do usuário, incluindo as preferências e foto de perfil
$sql = "SELECT nome, email, tipo, cpf, crn, preferencias, foto_perfil FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header("Location: ../logout.php");
    exit();
}

// Lista de todas as opções de preferências disponíveis
$opcoes_preferencias = [
    'Sem Glúten', 'Sem Lactose', 'Vegetariano', 'Sem Oleaginosas',
    'Pouco Carboidrato (Low Carb)', 'Rico em Proteína', 'Baixo Sódio', 'Para Diabéticos',
    'Culinária Rápida (até 30 min)', 'Receitas Econômicas', 'Comida Conforto', 'Sobremesas Fit'
];

// Converte a string de preferências do banco em um array
$preferencias_salvas = !empty($usuario['preferencias']) && $usuario['preferencias'] !== 'Sem preferencias' ? explode(',', $usuario['preferencias']) : [];

// Define a foto de perfil (ou placeholder)
$foto_perfil = !empty($usuario['foto_perfil']) ? $base_url . '/' . $usuario['foto_perfil'] : null;
?>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>GuiaFit - Meu Perfil</title>
    <link rel="stylesheet" href="perfil.css" />
    <style>
        /* --- ESTILOS DA FOTO DE PERFIL --- */
        .perfil-foto-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .perfil-foto-container {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid #4a7c41;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .perfil-foto-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .perfil-foto-placeholder {
            color: #999;
            font-size: 0.9em;
            text-align: center;
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .perfil-foto-placeholder svg {
            width: 50px;
            height: 50px;
            color: #aaa;
        }

        .perfil-foto-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-foto {
            padding: 8px 18px;
            border: none;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85em;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-foto-upload {
            background-color: #4a7c41;
            color: white;
        }

        .btn-foto-upload:hover {
            background-color: #3a6333;
            transform: scale(1.05);
        }

        .btn-foto-remove {
            background-color: #f1f1f1;
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }

        .btn-foto-remove:hover {
            background-color: #fef5f5;
        }

        .foto-upload-input {
            display: none;
        }

        .foto-upload-info {
            font-size: 0.75em;
            color: #888;
            text-align: center;
        }
    </style>
</head>

<main class="perfil-main">
    <div class="perfil-container">
        <h1>Meu Perfil</h1>
        
        <!-- Seção de Foto de Perfil -->
        <section class="perfil-section">
            <h2>Foto de Perfil</h2>
            <div class="perfil-foto-section">
                <div class="perfil-foto-container">
                    <?php if ($foto_perfil): ?>
                        <img src="<?php echo $foto_perfil; ?>" alt="Foto de perfil de <?php echo htmlspecialchars($usuario['nome']); ?>" id="foto-perfil-exibida">
                    <?php else: ?>
                        <div class="perfil-foto-placeholder" id="foto-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>Sem foto</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form action="atualizar_perfil.php" method="POST" enctype="multipart/form-data" class="perfil-foto-actions" id="form-foto-perfil">
                    <input type="file" id="foto_perfil_input" name="foto_perfil" class="foto-upload-input" accept="image/jpeg,image/png,image/gif,image/webp">
                    <button type="button" class="btn-foto btn-foto-upload" onclick="document.getElementById('foto_perfil_input').click()">📷 Alterar Foto</button>
                    <?php if ($foto_perfil): ?>
                        <button type="submit" name="remover_foto" class="btn-foto btn-foto-remove">🗑️ Remover Foto</button>
                    <?php endif; ?>
                </form>
                <span class="foto-upload-info">JPG, PNG, GIF ou WEBP • Máx 25MB • Com recorte</span>
            </div>
        </section>

        <section class="perfil-section">
            <h2>Suas Informações</h2>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Nome</span>
                    <span class="info-value"><?php echo htmlspecialchars($usuario['nome']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($usuario['email']); ?></span>
                </div>
                
                <?php if (!empty($usuario['cpf'])): ?>
                    <div class="info-item">
                        <span class="info-label">CPF</span>
                        <span class="info-value"><?php echo htmlspecialchars($usuario['cpf']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($usuario['tipo'] === 'nutricionista'): ?>
                    <div class="info-item">
                        <span class="info-label">CRN</span>
                        <span class="info-value"><?php echo htmlspecialchars($usuario['crn']); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Seção de Preferências -->
        <section class="perfil-section">
            <h2>Preferências Alimentares</h2>
            <p style="margin-bottom: 10px;">Selecione suas preferências para receber recomendações de receitas personalizadas.</p>
            <form action="atualizar_perfil.php" method="POST" class="perfil-form">
                <div class="preferencias-grid">
                    <?php foreach ($opcoes_preferencias as $preferencia): ?>
                        <label class="checkbox-container-pref">
                            <?php echo htmlspecialchars($preferencia); ?>
                            <input 
                                type="checkbox" 
                                name="preferencias[]" 
                                value="<?php echo htmlspecialchars($preferencia); ?>"
                                <?php echo in_array($preferencia, $preferencias_salvas) ? 'checked' : ''; ?>
                            >
                            <span class="checkmark-pref"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="form-buttons">
                    <button type="submit" name="update_preferences" class="btn-primary">Salvar Preferências</button>
                    <button type="button" id="btn-clear-preferences" class="btn-cancel">Limpar</button>
                </div>
            </form>
        </section>

        <!-- Seção para Alterar Email -->
        <section class="perfil-section">
            <h2>Alterar Email</h2>
            <form action="atualizar_perfil.php" method="POST" class="perfil-form">
                <label for="novo_email">Novo Email</label>
                <input type="email" id="novo_email" name="novo_email" class="form-input" placeholder="Digite o novo endereço de email">
                <label for="senha_atual_email">Senha Atual (para confirmar)</label>
                <input type="password" id="senha_atual_email" name="senha_atual" class="form-input" placeholder="Digite sua senha para salvar" required>
                <button type="submit" name="update_email" class="btn-primary">Salvar Novo Email</button>
            </form>
        </section>

        <!-- Seção para Alterar Senha -->
        <section class="perfil-section">
            <h2>Alterar Senha</h2>
            <button id="btn-show-password-form" class="btn-secondary">Alterar Senha</button>
            <div id="change-password-section" class="hidden-section">
                <form id="form-change-password" action="atualizar_perfil.php" method="POST" class="perfil-form">
                    <label for="senha_atual_pwd">Senha Atual</label>
                    <input type="password" id="senha_atual_pwd" name="senha_atual" class="form-input" placeholder="Confirme sua senha atual" required>
                    <label for="nova_senha">Nova Senha</label>
                    <input type="password" id="nova_senha" name="nova_senha" class="form-input" placeholder="Mínimo 8 caracteres" required pattern=".{8,16}" title="A senha deve ter entre 8 e 16 caracteres.">
                    <label for="confirmar_nova_senha">Confirmar Nova Senha</label>
                    <input type="password" id="confirmar_nova_senha" name="confirmar_nova_senha" class="form-input" placeholder="Repita a nova senha" required>
                    <p id="password-mismatch-error" class="error-message"></p>
                    <div class="form-buttons">
                        <button type="submit" name="update_password" class="btn-primary">Salvar Nova Senha</button>
                        <button type="button" id="btn-cancel-password" class="btn-cancel">Cancelar</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Zona de Perigo - Excluir Conta -->
        <section class="perfil-section danger-zone">
            <h2>Excluir Conta</h2>
            <p>Esta ação é irreversível. Todos os seus dados serão permanentemente removidos.</p>
            <form action="excluir_conta.php" method="POST" onsubmit="return confirm('Você tem certeza ABSOLUTA que deseja excluir sua conta? Esta ação não pode ser desfeita.');">
                <label for="senha_exclusao">Confirme sua Senha para Excluir</label>
                <input style="margin-top: 10px;" type="password" id="senha_exclusao" name="senha_exclusao" class="form-input" placeholder="Sua senha atual" required>
                <div class="form-buttons">
                    <button type="submit" class="btn-danger">Excluir Minha Conta</button>
                </div>
            </form>
        </section>
    </div>
</main>

<script>
    // Base do projeto para o Cropper.js local (app/assets/vendor/cropperjs)
    window.CROPPER_BASE_URL = <?php echo json_encode($base_url, JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="<?php echo $base_url; ?>/app/assets/js/crop_foto.js?v=2.3"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- SISTEMA DE RECORTE DE FOTO DE PERFIL ---
    const fotoInput = document.getElementById('foto_perfil_input');
    const formFoto = document.getElementById('form-foto-perfil');

    if (fotoInput) {
        fotoInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                // Abre o modal de recorte
                cropFotoInput(this, function(previewUrl) {
                    // Atualiza o preview na tela
                    const imgExibida = document.getElementById('foto-perfil-exibida');
                    const placeholder = document.getElementById('foto-placeholder');
                    
                    if (imgExibida) {
                        imgExibida.src = previewUrl;
                    } else if (placeholder) {
                        // Cria a img se não existir
                        const container = placeholder.parentElement;
                        placeholder.style.display = 'none';
                        const novaImg = document.createElement('img');
                        novaImg.id = 'foto-perfil-exibida';
                        novaImg.src = previewUrl;
                        novaImg.alt = 'Foto de perfil';
                        container.appendChild(novaImg);
                    }
                });

                // O crop_foto.js NÃO dispara mais 'change' sozinho (loop removido),
                // então o envio é feito aqui uma única vez após o recorte.
                // Para evitar submit duplicado, aguardamos um pequeno tempo
                // (tempo do recorte) e enviamos.
                setTimeout(function () {
                    if (formFoto && !formFoto.dataset.envidov) {
                        formFoto.dataset.envidov = '1';
                        formFoto.submit();
                    }
                }, 2500);
            }
        });
    }

    // Lógica para o formulário de senha
    const btnShowPasswordForm = document.getElementById('btn-show-password-form');
    const btnCancelPassword = document.getElementById('btn-cancel-password');
    const passwordSection = document.getElementById('change-password-section');
    const passwordForm = document.getElementById('form-change-password');
    const novaSenhaInput = document.getElementById('nova_senha');
    const confirmarSenhaInput = document.getElementById('confirmar_nova_senha');
    const senhaAtualPwdInput = document.getElementById('senha_atual_pwd');
    const errorMessage = document.getElementById('password-mismatch-error');

    if (btnShowPasswordForm) {
        btnShowPasswordForm.addEventListener('click', () => {
            passwordSection.classList.add('active');
            btnShowPasswordForm.style.display = 'none';
        });
    }

    if (btnCancelPassword) {
        btnCancelPassword.addEventListener('click', () => {
            passwordSection.classList.remove('active');
            btnShowPasswordForm.style.display = 'inline-block';
            senhaAtualPwdInput.value = '';
            novaSenhaInput.value = '';
            confirmarSenhaInput.value = '';
            errorMessage.textContent = '';
        });
    }

    if (passwordForm) {
        passwordForm.addEventListener('submit', (e) => {
            errorMessage.textContent = '';
            if (novaSenhaInput.value !== confirmarSenhaInput.value) {
                e.preventDefault();
                errorMessage.textContent = 'As senhas não coincidem. Por favor, tente novamente.';
            }
        });
    }

    // Lógica para o botão Limpar Preferências
    const btnClearPreferences = document.getElementById('btn-clear-preferences');
    if (btnClearPreferences) {
        btnClearPreferences.addEventListener('click', () => {
            const checkboxes = document.querySelectorAll('input[name="preferencias[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
        });
    }
});
</script>

</body>
</html>