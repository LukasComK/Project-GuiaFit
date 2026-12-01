<?php
$root = dirname(__DIR__, 3); // Sobe três níveis de diretório (de /nutricionista/ para a raiz do projeto)
include $root . '/app/config/header.php';
require_once $root . '/app/config/config.php';

// Proteção e validação do ID da receita
if (!isset($_SESSION['logado']) || $_SESSION['usuario_tipo'] !== 'nutricionista' || !isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    exit('Acesso inválido.');
}
$receita_id = $_GET['id'];

// Busca o título da receita para exibir na confirmação
$sql = "SELECT titulo FROM receitas WHERE id = ? AND usuario_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$receita_id, $_SESSION['usuario_id']]);
$receita = $stmt->fetch();

if (!$receita) {
    exit('Receita não encontrada ou não tem permissão para a excluir.');
}
?>
<title>Confirmar Exclusão - GuiaFit</title>

<main class="receitas-main">
    <div class="receitas-container">
        <h1>Confirmar Exclusão</h1>
        
        <section class="receitas-section danger-zone">
            <h2>Atenção!</h2>
            <p>Está prestes a excluir permanentemente a receita:</p>
            <p class="recipe-to-delete"><strong>"<?php echo htmlspecialchars($receita['titulo']); ?>"</strong></p>
            <p>Esta ação não pode ser desfeita. Para confirmar, por favor, insira a sua senha de acesso.</p>
            
            <form action="processa_exclusao_receita.php" method="POST" class="receitas-form">
                <input type="hidden" name="receita_id" value="<?php echo $receita_id; ?>">

                <label for="senha_confirmacao">Sua Senha</label>
                <input type="password" id="senha_confirmacao" name="senha_confirmacao" class="form-input" placeholder="Digite a sua senha para confirmar" required>

                <div class="form-buttons">
                    <!-- BOTÕES AGORA COM AS CLASSES DE ESTILO CORRETAS -->
                    <a href="minhas_receitas.php" class="btn-cancel">Cancelar</a>
                    <button type="submit" class="btn-danger">Confirmar e Excluir Receita</button>
                </div>
            </form>
        </section>
    </div>
</main>

</body>
</html>
