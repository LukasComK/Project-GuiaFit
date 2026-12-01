<?php
session_start();
$root = dirname(__DIR__, 2);
require_once $root . '/app/config/config.php';

// Proteção: Garante que o utilizador está autenticado e que os dados foram enviados
if (!isset($_SESSION['logado']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['receita_id'])) {
    header("Location: " . $base_url . "/index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$receita_id = $_POST['receita_id'];

// 1. Busca a lista atual de receitas salvas
$sql_get = "SELECT receitas_salvas FROM usuarios WHERE id = ?";
$stmt_get = $conn->prepare($sql_get);
$stmt_get->execute([$usuario_id]);
$saved_string = $stmt_get->fetchColumn();

// Converte a string em array. Se estiver vazia, cria um array vazio.
$saved_array = !empty($saved_string) ? explode(',', $saved_string) : [];

// 2. Verifica se a receita já está na lista
$key = array_search($receita_id, $saved_array);

if ($key !== false) {
    // Se já existe, remove (des-salva)
    unset($saved_array[$key]);
} else {
    // Se não existe, adiciona (salva)
    $saved_array[] = $receita_id;
}

// 3. Converte o array de volta para uma string para guardar na base de dados
$new_saved_string = implode(',', $saved_array);

// 4. Atualiza a base de dados com a nova lista
$sql_update = "UPDATE usuarios SET receitas_salvas = ? WHERE id = ?";
$stmt_update = $conn->prepare($sql_update);
$stmt_update->execute([$new_saved_string, $usuario_id]);

// 5. Redireciona o utilizador de volta para a página da receita
header("Location: exibir_receita.php?id=" . $receita_id);
exit();
?>
