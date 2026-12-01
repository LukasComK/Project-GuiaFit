<?php
// Endpoint para sugestões de pesquisa em tempo real
session_start();
$root = dirname(__DIR__, 2);
require_once $root . '/app/config/config.php';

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

// Define o cabeçalho como JSON
header('Content-Type: application/json; charset=utf-8');

// Verifica se o termo de busca foi enviado
if (!isset($_GET['q']) || empty(trim($_GET['q']))) {
    echo json_encode([]);
    exit();
}

$termo = trim($_GET['q']);
$termo_like = '%' . $termo . '%';

// Busca receitas publicadas que correspondam ao termo (título, descrição ou ingredientes)
$tem_status = false;
try {
    $stmt_c = $conn->prepare("SHOW COLUMNS FROM receitas LIKE 'status'");
    $stmt_c->execute();
    $tem_status = (bool) $stmt_c->fetchColumn();
} catch (Exception $e) { $tem_status = false; }

$sql = "SELECT r.id, r.titulo, r.descricao, r.imagem, r.avaliacao
        FROM receitas r
        WHERE (r.titulo LIKE ? OR r.descricao LIKE ? OR r.ingredientes LIKE ?)";
if ($tem_status) {
    $sql .= " AND r.status = 'publicado'";
}
$sql .= " ORDER BY r.avaliacao DESC, r.criado_em DESC
        LIMIT 6";

$stmt = $conn->prepare($sql);
$stmt->execute([$termo_like, $termo_like, $termo_like]);
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Formata os dados para o frontend
$resultado = [];
foreach ($receitas as $receita) {
    // Gera estrelas
    $avaliacao = (float)$receita['avaliacao'];
    $estrelas = '';
    if ($avaliacao > 0) {
        $estrelasCheias = round($avaliacao);
        $estrelas = str_repeat('★', $estrelasCheias) . str_repeat('☆', 5 - $estrelasCheias);
    } else {
        $estrelas = '☆☆☆☆☆';
    }

    $resultado[] = [
        'id' => $receita['id'],
        'titulo' => $receita['titulo'],
        'descricao' => mb_substr($receita['descricao'], 0, 80) . (mb_strlen($receita['descricao']) > 80 ? '...' : ''),
        'imagem' => $base_url . '/' . $receita['imagem'],
        'avaliacao' => number_format($avaliacao, 1, '.'),
        'estrelas' => $estrelas,
        'url' => $base_url . '/app/receitas/exibir_receita.php?id=' . $receita['id']
    ];
}

echo json_encode($resultado);