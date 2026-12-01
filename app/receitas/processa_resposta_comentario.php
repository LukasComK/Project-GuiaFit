<?php
session_start();
$root = dirname(__DIR__, 2);
require_once $root . '/app/config/config.php';
require_once $root . '/app/config/validar_links.php';

// Define a URL base
$serverName = $_SERVER['SERVER_NAME'] ?? '';
$serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
$isLocalEnvironment = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
    || in_array($serverAddr, ['127.0.0.1', '::1'], true);

if ($isLocalEnvironment) {
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . '/project_guia_fit';
} else {
    $base_url = "http://" . $_SERVER['HTTP_HOST'];
}

// Verifica se o usuário está logado
if (!isset($_SESSION['logado']) || !isset($_SESSION['usuario_id'])) {
    exit('Acesso não autorizado.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $base_url . "/index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$receita_id = isset($_POST['receita_id']) ? filter_var($_POST['receita_id'], FILTER_VALIDATE_INT) : null;
$comentario_pai_id = isset($_POST['comentario_pai_id']) ? filter_var($_POST['comentario_pai_id'], FILTER_VALIDATE_INT) : null;
$resposta = isset($_POST['resposta']) ? trim($_POST['resposta']) : '';

if (!$receita_id || !$comentario_pai_id || empty($resposta)) {
    header("Location: exibir_receita.php?id=" . $receita_id);
    exit();
}

// --- SEGURANÇA: BLOQUEAR LINKS EXTERNOS NAS RESPOSTAS ---
if (contemLinkExterno($resposta)) {
    $type = 'erro';
    $title = urlencode('Link Não Permitido');
    $desc = urlencode('Não é permitido publicar links externos nas respostas.');
    $return_url = urlencode($base_url . '/app/receitas/exibir_receita.php?id=' . $receita_id);
    header("Location: {$base_url}/app/status/status.php?type=$type&title=$title&desc=$desc&return_url=$return_url");
    exit();
}

// Verifica se o comentário pai existe e pertence à mesma receita
$sql_check = "SELECT id, comentario_pai_id FROM comentarios WHERE id = ? AND receita_id = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->execute([$comentario_pai_id, $receita_id]);
$pai_verificado = $stmt_check->fetch();

if (!$pai_verificado) {
    header("Location: exibir_receita.php?id=" . $receita_id);
    exit();
}

// --- NORMALIZA PARA 1 CAMADA (estilo Facebook/Instagram) ---
// Se o comentário pai for uma resposta (tem outro pai), usa o comentário PRINCIPAL como pai
$pai_final = $comentario_pai_id;
if ($pai_verificado['comentario_pai_id'] !== null) {
    // O pai é uma resposta → resolve para o principal
    $sql_raiz = "SELECT comentario_pai_id FROM comentarios WHERE id = ? AND receita_id = ?";
    $stmt_raiz = $conn->prepare($sql_raiz);
    $stmt_raiz->execute([$pai_verificado['comentario_pai_id'], $receita_id]);
    $raiz = $stmt_raiz->fetch();
    
    if ($raiz && $raiz['comentario_pai_id'] === null) {
        // A resposta tinha pai principal → usa o principal
        $pai_final = $pai_verificado['comentario_pai_id'];
    }
    // Se o raiz for null (caso raro), mantém o pai original
}

// Insere a resposta com o pai final (sempre o principal)
try {
    $sql = "INSERT INTO comentarios (receita_id, usuario_id, comentario, comentario_pai_id) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$receita_id, $usuario_id, $resposta, $pai_final]);
} catch (PDOException $e) {
    // Erro silencioso
}

// Redireciona de volta para a receita
header("Location: exibir_receita.php?id=" . $receita_id);
exit();