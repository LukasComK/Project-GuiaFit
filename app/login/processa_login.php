<?php
// LÓGICA DO "LEMBRAR-ME"
// Esta verificação DEVE vir ANTES de session_start().
// Verificamos se o checkbox com o name="lembrar" foi enviado pelo formulário.
if (isset($_POST['lembrar'])) {
    // Se sim, calculamos 30 dias em segundos (60s * 60m * 24h * 30d).
    $tempo_de_vida = 60 * 60 * 24 * 30; // 30 dias
    // E definimos que o cookie da sessão do usuário deve durar esse tempo.
    session_set_cookie_params($tempo_de_vida);
}
// Se o checkbox não foi marcado, a sessão usará o tempo padrão (até o navegador fechar).

// Agora, iniciamos a sessão com as configurações corretas.
session_start();

// O resto do seu código permanece igual.
require_once '../config/config.php';

// Garante que os dados vieram do formulário
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (empty($_POST['email']) || empty($_POST['senha'])) {
        // Se os campos estiverem vazios, redireciona com erro
        header("Location: login.php?erro=vazio");
        exit();
    }

    $email = $_POST['email'];
    $senha = $_POST['senha'];

    $sql = "SELECT id, nome, senha, tipo, foto_perfil, admin FROM usuarios WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$email]);

    if ($stmt->rowCount() > 0) {
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verifica a senha
        if (password_verify($senha, $usuario['senha'])) {
            // SUCESSO! Cria a sessão
            session_regenerate_id(true); // Boa prática de segurança
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_tipo'] = $usuario['tipo'];
            $_SESSION['usuario_foto'] = $usuario['foto_perfil'];
            $_SESSION['usuario_admin'] = !empty($usuario['admin']) ? (int)$usuario['admin'] : 0;
            $_SESSION['logado'] = true;

            // Redireciona para a página principal
            header("Location: ../../index.php");
            exit();

        } else {
            // FALHA: Senha incorreta. Redireciona de volta para o login com um aviso.
            header("Location: login.php?erro=credenciais");
            exit();
        }
    } else {
        // FALHA: E-mail não encontrado. Redireciona com o mesmo aviso.
        header("Location: login.php?erro=credenciais");
        exit();
    }
} else {
    // Se não for POST, redireciona para a home
    header("Location: ../../index.php");
    exit();
}