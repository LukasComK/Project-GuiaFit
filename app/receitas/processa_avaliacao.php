<?php
session_start();
$root = dirname(__DIR__, 2);
require_once $root . '/app/config/config.php';

// 1. Validações de segurança
if (!isset($_SESSION['logado']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['receita_id']) || !isset($_POST['nota'])) {
    header("Location: " . $base_url . "/index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$receita_id = filter_var($_POST['receita_id'], FILTER_VALIDATE_INT);
$nota = filter_var($_POST['nota'], FILTER_VALIDATE_INT);

if ($receita_id === false || $nota === false || $nota < 0 || $nota > 5) {
    // Dados inválidos, volta para a receita
    header("Location: exibir_receita.php?id=" . $receita_id);
    exit();
}

try {
    // 2. Verifica se o utilizador já avaliou esta receita
    $sql_check = "SELECT id FROM avaliacoes WHERE receita_id = ? AND usuario_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->execute([$receita_id, $usuario_id]);
    $avaliacao_existente_id = $stmt_check->fetchColumn();

    if ($nota == 0) {
        // Se a nota for 0, o utilizador quer cancelar a avaliação
        if ($avaliacao_existente_id) {
            $sql_delete = "DELETE FROM avaliacoes WHERE id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->execute([$avaliacao_existente_id]);
        }
    } elseif ($avaliacao_existente_id) {
        // Se já existe uma avaliação, atualiza-a
        $sql_update = "UPDATE avaliacoes SET nota = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->execute([$nota, $avaliacao_existente_id]);
    } else {
        // Se não existe, insere uma nova avaliação
        $sql_insert = "INSERT INTO avaliacoes (receita_id, usuario_id, nota) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->execute([$receita_id, $usuario_id, $nota]);
    }

    // 3. Recalcula a média de avaliações para a receita
    $sql_avg = "SELECT AVG(nota) as media FROM avaliacoes WHERE receita_id = ?";
    $stmt_avg = $conn->prepare($sql_avg);
    $stmt_avg->execute([$receita_id]);
    $nova_media = $stmt_avg->fetchColumn();
    $nova_media_formatada = number_format($nova_media ?? 0, 1, '.');

    // 4. Atualiza a coluna 'avaliacao' na tabela 'receitas'
    $sql_update_recipe = "UPDATE receitas SET avaliacao = ? WHERE id = ?";
    $stmt_update_recipe = $conn->prepare($sql_update_recipe);
    $stmt_update_recipe->execute([$nova_media_formatada, $receita_id]);

} catch (PDOException $e) {
    // Em caso de erro, pode redirecionar para uma página de erro ou simplesmente de volta
    // Para simplificar, apenas redirecionamos de volta
}

// 5. Redireciona o utilizador de volta para a página da receita
header("Location: exibir_receita.php?id=" . $receita_id);
exit();
?>
