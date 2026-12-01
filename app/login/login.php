<?php
// Bloco PHP para preparar a mensagem de erro que será exibida no HTML
$mensagem_erro = '';
if (isset($_GET['erro'])) {
    if ($_GET['erro'] === 'credenciais') {
        $mensagem_erro = 'E-mail ou senha inválidos.';
    } elseif ($_GET['erro'] === 'vazio') {
        $mensagem_erro = 'Por favor, preencha todos os campos.';
    } elseif ($_GET['erro'] === 'naologado') {
        $mensagem_erro = 'Você precisa fazer login para acessar esta página.';
    } elseif ($_GET['erro'] === 'naoadmin') {
        $mensagem_erro = 'Acesso restrito. Você precisa de permissão de administrador para acessar esta área.';
    }
}

// Define o caminho base para que os links de imagem funcionem corretamente
define('BASE_PATH', '');
$base_url = "http://" . $_SERVER['HTTP_HOST'] . BASE_PATH;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login Guiafit</title>
    <!-- Link para o ficheiro CSS externo -->
    <link rel="stylesheet" href="login.css" />
</head>
<body>
    <div class="container">
        <div class="login-box">
            <!-- PLACEHOLDER SUBSTITUÍDO PELA IMAGEM OFICIAL -->
            <img src="<?php echo $base_url; ?>/app/assets/main/logo.jpg" alt="GuiaFit Logo" class="logo-image">
            
            <h1>Bem-vindo ao Guiafit</h1>
            <p>O melhor site de receitas para você</p>

            <form action="processa_login.php" method="POST">
                <label for="email">Email</label>
                <div class="form-input-container">
                    <input type="email" id="email" name="email" class="form-input" placeholder="Digite seu email" required />
                </div>

                <label for="senha">Senha</label>
                <div class="password-field">
                    <input type="password" id="senha" name="senha" class="form-input" placeholder="Digite sua senha" required />
                    <span class="eye-placeholder">👁️</span>
                </div>

                <!-- Exibe a mensagem de erro, se houver -->
                <?php if (!empty($mensagem_erro)): ?>
                    <p id="login-error-message" class="login-error-message"><?php echo htmlspecialchars($mensagem_erro); ?></p>
                <?php endif; ?>

                <div class="options">
                    <label class="checkbox-container"> Lembrar-me
                        <input type="checkbox" name="lembrar" />
                        <span class="checkmark"></span>
                    </label>
                    <a href="esqueci_senha.php" class="forgot-password-link">Esqueceu a senha?</a>
                </div>

                <button type="submit" class="btn-primary">Log In</button>
                <p class="signup-link">Não tem uma conta? <a href="TipoCadastro.php">Cadastre-se</a></p>
            </form>
        </div>
        <div class="side-image-placeholder"></div>
    </div>

    <!-- Script para funcionalidades da página -->
    <script>
        // Funcionalidade 1: Mostrar/Esconder Senha
        const senhaInput = document.getElementById('senha');
        const eyeIcon = document.querySelector('.eye-placeholder');

        if (eyeIcon) {
            eyeIcon.addEventListener('click', () => {
                const isPassword = senhaInput.type === 'password';
                senhaInput.type = isPassword ? 'text' : 'password';
                eyeIcon.textContent = isPassword ? '🙈' : '👁️';
            });
        }

        // Funcionalidade 2: Esconder Mensagem de Erro ao digitar
        const emailInput = document.getElementById('email');
        const errorMessage = document.getElementById('login-error-message');

        function hideError() {
            if (errorMessage) {
                errorMessage.style.display = 'none';
            }
        }

        if(emailInput && senhaInput) {
            emailInput.addEventListener('input', hideError);
            senhaInput.addEventListener('input', hideError);
        }
    </script>
</body>
</html>
