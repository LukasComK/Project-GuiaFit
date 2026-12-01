<?php
// config.php

// Credenciais e parâmetros do banco são fornecidos pelo ambiente do servidor.
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: '';
$user = getenv('DB_USER') ?: '';
$dbPassword = getenv('DB_PASS');

$requiredVariables = [
    'DB_NAME' => $dbname,
    'DB_USER' => $user,
    'DB_PASS' => $dbPassword,
];
$missingVariables = [];
foreach ($requiredVariables as $name => $value) {
    if ($value === false || ($name !== 'DB_PASS' && trim($value) === '')) {
        $missingVariables[] = $name;
    }
}

if ($missingVariables) {
    $conn = null;
    $erro_conexao = 'Configuração incompleta. Defina no ambiente: ' . implode(', ', $missingVariables) . '.';
    return;
}

$password = (string) $dbPassword;
try {
    $conn = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $password);
    // Ativar o modo de erro do PDO para exceções
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Garantir comunicação em utf8mb4 (emoji, símbolos) mesmo se o servidor
    // tentar forçar outro charset por cima do DSN
    $conn->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    // Tratamento correto de strings unicode
    $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // NÃO usa die() aqui: alguns hosts (InfinityFree) transformam a saída
    // em HTTP 500 sem mostrar nada. Em vez disso, guarda o erro e permite
    // que cada script trate graciosamente (redirecionando para status.php).
    $erro_conexao = $e->getMessage();
    if (!isset($conn)) {
        $conn = null;
    }
}
?>
