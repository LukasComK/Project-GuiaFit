<?php
// --- AUTENTICAÇÃO DO PAINEL ADMIN ---
// Incluir este ficheiro no topo de TODAS as páginas de administração.
// Ele carrega a config e bloqueia quem não for admin.

require_once dirname(__DIR__, 2) . '/app/config/config.php';

@session_start();

// Define a URL base completa (http/https + host + caminho base)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ? 'https'
    : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$serverName = $_SERVER['SERVER_NAME'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
$serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
$isLocalEnvironment = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
    || in_array($serverAddr, ['127.0.0.1', '::1'], true);
$basePath = $isLocalEnvironment ? '/project_guia_fit' : '';
$base_url = $scheme . '://' . $serverName . $basePath;

// Bloqueia quem não é admin (ou não está logado)
$is_admin = isset($_SESSION['logado']) && $_SESSION['logado'] === true
    && !empty($_SESSION['usuario_admin']);

if (!$is_admin) {
    header("Location: {$base_url}/app/login/login.php?erro=naoadmin");
    exit();
}
