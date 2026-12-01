<?php
// Define o caminho base para que os links de imagem funcionem corretamente
// (mesma lógica do header.php: em WAMP local o projeto fica em /project_guia_fit)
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
    <title>Cadastro - Guiafit</title>
    <link rel="stylesheet" href="login.css?v=2.1" />
    <style>
        .foto-perfil-upload { display: flex; flex-direction: column; align-items: center; gap: 10px; margin: 15px 0; }
        .foto-preview-container { width: 120px; height: 120px; border-radius: 50%; overflow: hidden; border: 3px solid #4a7c41; background: #f0f0f0; display: flex; align-items: center; justify-content: center; position: relative; cursor: pointer; transition: border-color 0.3s, box-shadow 0.3s; }
        .foto-preview-container:hover { border-color: #5b973d; box-shadow: 0 0 10px rgba(74, 124, 65, 0.3); }
        .foto-preview-container img { width: 100%; height: 100%; object-fit: cover; }
        .foto-preview-placeholder { color: #999; font-size: 0.8em; text-align: center; padding: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; }
        .foto-preview-placeholder svg { width: 40px; height: 40px; color: #aaa; }
        .foto-upload-input { display: none; }
        .foto-upload-label { background-color: #f1f1f1; color: #333; padding: 8px 16px; border: 1px solid #ddd; border-radius: 20px; cursor: pointer; font-size: 0.85em; font-weight: 500; transition: all 0.3s; }
        .foto-upload-label:hover { background-color: #e1e1e1; border-color: #4a7c41; }
        .foto-upload-info { font-size: 0.75em; color: #888; text-align: center; }
        .cpf-error-msg { color: #e74c3c; font-size: 0.8em; margin-top: 5px; display: none; font-weight: 500; }
        .cpf-error-msg.visible { display: block; }
        .form-input.cpf-invalid { border-bottom-color: #e74c3c !important; }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-box" id="boxCadastro">
            <img src="<?php echo $base_url; ?>/app/assets/main/logo.jpg" alt="GuiaFit Logo" class="logo-image">

            <div id="opcoesCadastro">
                <h1 class="cadastro-title">Escolha seu tipo de cadastro</h1>
                <p class="cadastro-subtitle">Selecione uma das opções abaixo para começar.</p>
                <div class="tipo-cadastro-container">
                    <div class="tipo-cadastro-card" onclick="mostrarFormulario('cliente')">
                        <span class="card-icon">👤</span>
                        <span class="card-title">Sou Cliente</span>
                        <span class="card-description">Quero encontrar receitas.</span>
                    </div>
                    <div class="tipo-cadastro-card" onclick="mostrarFormulario('nutricionista')">
                        <span class="card-icon">🍏</span>
                        <span class="card-title">Sou Nutricionista</span>
                        <span class="card-description">Quero publicar receitas.</span>
                    </div>
                </div>
            </div>

            <!-- Formulário do Cliente -->
            <div id="form-cliente" class="form-box">
                <h2 class="form-title">Cadastro de Cliente</h2>
                <form action="cadastro_cliente.php" method="POST" enctype="multipart/form-data" onsubmit="return validarFormularioCPF('cpfCliente')">
                    <div class="foto-perfil-upload">
                        <div class="foto-preview-container" onclick="document.getElementById('fotoInputCliente').click()">
                            <div class="foto-preview-placeholder" id="fotoPlaceholderCliente">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                <span>Adicionar foto</span>
                            </div>
                            <img id="fotoPreviewCliente" style="display:none;" alt="Preview da foto">
                        </div>
                        <input type="file" id="fotoInputCliente" name="foto_perfil" class="foto-upload-input" accept="image/jpeg,image/png,image/gif,image/webp">
                        <label for="fotoInputCliente" class="foto-upload-label">📷 Escolher foto</label>
                        <span class="foto-upload-info">JPG, PNG, GIF ou WEBP • Máx 25MB • Com recorte</span>
                    </div>

                    <label for="nomeCliente">Nome</label>
                    <input type="text" name="nome" id="nomeCliente" class="form-input" placeholder="Digite seu nome completo" required>

                    <label for="emailCliente">Email</label>
                    <input type="email" name="email" id="emailCliente" class="form-input" placeholder="Digite seu melhor email" required>

                    <label for="cpfCliente">CPF</label>
                    <input type="text" name="cpf" id="cpfCliente" class="form-input" placeholder="___.___.___-__" required minlength="14" maxlength="14">
                    <span class="cpf-error-msg" id="cpfErrorCliente">CPF inválido. Verifique os números digitados.</span>

                    <label for="telefoneCliente">Celular</label>
                    <input type="text" name="telefone" id="telefoneCliente" class="form-input" placeholder="(00) 00000-0000" required maxlength="15">

                    <label for="senhaCliente">Senha</label>
                    <input type="password" name="senha" id="senhaCliente" class="form-input" placeholder="Crie uma senha forte" required pattern=".{8,16}" title="A senha deve ter entre 8 e 16 caracteres.">

                    <button type="submit" class="btn-primary">Finalizar Cadastro</button>
                </form>
            </div>

            <!-- Formulário do Nutricionista -->
            <div id="form-nutricionista" class="form-box">
                <h2 class="form-title">Cadastro de Nutricionista</h2>
                <form action="cadastro_nutricionista.php" method="POST" enctype="multipart/form-data" onsubmit="return validarFormularioCPF('cpfNutri')">
                    <div class="foto-perfil-upload">
                        <div class="foto-preview-container" onclick="document.getElementById('fotoInputNutri').click()">
                            <div class="foto-preview-placeholder" id="fotoPlaceholderNutri">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                <span>Adicionar foto</span>
                            </div>
                            <img id="fotoPreviewNutri" style="display:none;" alt="Preview da foto">
                        </div>
                        <input type="file" id="fotoInputNutri" name="foto_perfil" class="foto-upload-input" accept="image/jpeg,image/png,image/gif,image/webp">
                        <label for="fotoInputNutri" class="foto-upload-label">📷 Escolher foto</label>
                        <span class="foto-upload-info">JPG, PNG, GIF ou WEBP • Máx 25MB • Com recorte</span>
                    </div>

                    <label for="nomeNutri">Nome</label>
                    <input type="text" name="nome" id="nomeNutri" class="form-input" placeholder="Digite seu nome completo" required>

                    <label for="emailNutri">Email</label>
                    <input type="email" name="email" id="emailNutri" class="form-input" placeholder="Digite seu email profissional" required>
                    
                    <label for="cpfNutri">CPF</label>
                    <input type="text" name="cpf" id="cpfNutri" class="form-input" placeholder="___.___.___-__" required minlength="14" maxlength="14">
<span class="cpf-error-msg" id="cpfErrorNutri">CPF inválido. Verifique os números digitados.</span>

                    <label for="telefoneNutri">Celular</label>
                    <input type="text" name="telefone" id="telefoneNutri" class="form-input" placeholder="(00) 00000-0000" required maxlength="15">

                    <label for="senhaNutri">Senha</label>
                    <input type="password" name="senha" id="senhaNutri" class="form-input" placeholder="Crie uma senha forte" required pattern=".{8,16}" title="A senha deve ter entre 8 e 16 caracteres.">

                    <label for="crnNutri">CRN</label>
                    <input type="text" name="crn" id="crnNutri" class="form-input" placeholder="Ex: CRN-3 123.453" required minlength="11" maxlength="13">

                    <button type="submit" class="btn-primary">Finalizar Cadastro</button>
                </form>
            </div>

            <a class="back-link" href="login.php">← Voltar para o Login</a>
        </div>

        <div class="side-image-placeholder"></div>
    </div>

<script>
    // Base do projeto para o Cropper.js local (app/assets/vendor/cropperjs)
    window.CROPPER_BASE_URL = <?php echo json_encode($base_url, JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="<?php echo $base_url; ?>/app/assets/js/crop_foto.js?v=2.3"></script>
<script>
    function mostrarFormulario(tipo) {
        const opcoesCadastro = document.getElementById('opcoesCadastro');
        const formCliente = document.getElementById('form-cliente');
        const formNutricionista = document.getElementById('form-nutricionista');
        const boxCadastro = document.getElementById('boxCadastro');

        opcoesCadastro.classList.add('fade-out');

        setTimeout(() => {
            opcoesCadastro.style.display = 'none';

            if (tipo === 'cliente') {
                formCliente.style.display = 'block';
                setTimeout(() => formCliente.classList.add('fade-in'), 10);
            } else if (tipo === 'nutricionista') {
                formNutricionista.style.display = 'block';
                boxCadastro.classList.add('scroll-nutricionista');
                setTimeout(() => formNutricionista.classList.add('fade-in'), 10);
            }
        }, 300);
    }

    // --- SISTEMA DE RECORTE DE FOTO NO CADASTRO ---
    document.addEventListener('DOMContentLoaded', () => {
        const inputCliente = document.getElementById('fotoInputCliente');
        const inputNutri = document.getElementById('fotoInputNutri');

        function configurarRecorte(input, previewId, placeholderId) {
            if (!input) return;
            input.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    cropFotoInput(this, function(previewUrl) {
                        const preview = document.getElementById(previewId);
                        const placeholder = document.getElementById(placeholderId);
                        if (preview) {
                            preview.src = previewUrl;
                            preview.style.display = 'block';
                        }
                        if (placeholder) {
                            placeholder.style.display = 'none';
                        }
                    });
                }
            });
        }

        configurarRecorte(inputCliente, 'fotoPreviewCliente', 'fotoPlaceholderCliente');
        configurarRecorte(inputNutri, 'fotoPreviewNutri', 'fotoPlaceholderNutri');
    });

    // --- FUNÇÃO DE VALIDAÇÃO DE CPF NO SUBMIT ---
    function validarFormularioCPF(cpfId) {
        const cpfInput = document.getElementById(cpfId);
        if (!cpfInput) return true;
        
        if (!validarCPF(cpfInput.value)) {
            mostrarErroCPF(cpfId, true);
            cpfInput.focus();
            return false;
        }
        mostrarErroCPF(cpfId, false);
        return true;
    }

    // --- FUNÇÃO PARA MOSTRAR/OCULTAR MENSAGEM DE ERRO DO CPF ---
    function mostrarErroCPF(cpfId, mostrar) {
        const cpfInput = document.getElementById(cpfId);
        const errorId = cpfId === 'cpfCliente' ? 'cpfErrorCliente' : 'cpfErrorNutri';
        const errorMsg = document.getElementById(errorId);
        
        if (mostrar) {
            cpfInput.classList.add('cpf-invalid');
            if (errorMsg) errorMsg.classList.add('visible');
        } else {
            cpfInput.classList.remove('cpf-invalid');
            if (errorMsg) errorMsg.classList.remove('visible');
        }
    }

    // --- FUNÇÃO DE VALIDAÇÃO DE CPF (FRONTEND) ---
    function validarCPF(cpf) {
        cpf = cpf.replace(/[^\d]+/g, '');
        if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;
        
        let soma = 0;
        for (let i = 0; i < 9; i++) soma += parseInt(cpf.charAt(i)) * (10 - i);
        let resto = soma % 11;
        let digito1 = resto < 2 ? 0 : 11 - resto;
        if (parseInt(cpf.charAt(9)) !== digito1) return false;
        
        soma = 0;
        for (let i = 0; i < 10; i++) soma += parseInt(cpf.charAt(i)) * (11 - i);
        resto = soma % 11;
        let digito2 = resto < 2 ? 0 : 11 - resto;
        if (parseInt(cpf.charAt(10)) !== digito2) return false;
        
        return true;
    }

    // --- SCRIPT DE FORMATAÇÃO AUTOMÁTICA OTIMIZADO ---
    document.addEventListener('DOMContentLoaded', () => {
        
        const formatarCPF = (cpfInput) => {
            if (!cpfInput) return;
            cpfInput.addEventListener('input', (e) => {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 9) {
                    value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
                } else if (value.length > 6) {
                    value = value.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
                } else if (value.length > 3) {
                    value = value.replace(/(\d{3})(\d{1,3})/, '$1.$2');
                }
                e.target.value = value;
            });
        };

        formatarCPF(document.getElementById('cpfCliente'));
        formatarCPF(document.getElementById('cpfNutri'));

        // --- MÁSCARA AUTOMÁTICA DE TELEFONE ---
        const formatarTelefone = (telInput) => {
            if (!telInput) return;
            telInput.addEventListener('input', (e) => {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) value = value.substring(0, 11);
                if (value.length > 10) {
                    value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                } else if (value.length > 6) {
                    value = value.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
                } else if (value.length > 2) {
                    value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
                } else if (value.length > 0) {
                    value = value.replace(/(\d{0,2})/, '($1');
                }
                e.target.value = value;
            });
        };

        formatarTelefone(document.getElementById('telefoneCliente'));
        formatarTelefone(document.getElementById('telefoneNutri'));

        // --- VALIDAÇÃO EM TEMPO REAL DO CPF (ao sair do campo) ---
        const cpfClienteInput = document.getElementById('cpfCliente');
        const cpfNutriInput = document.getElementById('cpfNutri');

        if (cpfClienteInput) {
            cpfClienteInput.addEventListener('blur', function() {
                if (this.value.length === 14) {
                    mostrarErroCPF('cpfCliente', !validarCPF(this.value));
                } else {
                    mostrarErroCPF('cpfCliente', false);
                }
            });
            cpfClienteInput.addEventListener('input', function() {
                if (this.value.length < 14) {
                    mostrarErroCPF('cpfCliente', false);
                }
            });
        }

        if (cpfNutriInput) {
            cpfNutriInput.addEventListener('blur', function() {
                if (this.value.length === 14) {
                    mostrarErroCPF('cpfNutri', !validarCPF(this.value));
                } else {
                    mostrarErroCPF('cpfNutri', false);
                }
            });
            cpfNutriInput.addEventListener('input', function() {
                if (this.value.length < 14) {
                    mostrarErroCPF('cpfNutri', false);
                }
            });
        }
        
        const crnInput = document.getElementById('crnNutri');
        if (crnInput) {
            crnInput.addEventListener('focus', (e) => {
                if (e.target.value === '') e.target.value = 'CRN-';
            });
            crnInput.addEventListener('input', (e) => {
                let value = e.target.value;
                if (!value.toUpperCase().startsWith('CRN-')) value = 'CRN-';
                let numericPart = value.substring(4).replace(/[^0-9]/g, '');
                let maskedValue = 'CRN-';
                if (numericPart.length > 0) maskedValue += numericPart.substring(0, 1);
                if (numericPart.length > 1) maskedValue += ' ' + numericPart.substring(1, 4);
                if (numericPart.length > 4) maskedValue += '.' + numericPart.substring(4, 7);
                e.target.value = maskedValue;
            });
        }
    });
</script>

</body>
</html>