<?php
/**
 * API DE HISTÓRICO DE CHAT — GuiaFit
 * Ações:
 *   action=listar_conversas    -> lista conversas do usuário
 *   action=criar_conversa      -> cria nova conversa e retorna id
 *   action=listar_mensagens    -> mensagens de uma conversa (conversa_id)
 *   action=salvar_mensagem     -> salva uma mensagem (conversa_id, remetente, texto, imagem?)
 *   action=deletar_conversa    -> apaga conversa (conversa_id)
 *   action=atualizar_titulo    -> atualiza título da conversa
 *
 * IMPORTANTE: este arquivo SEMPRE retorna JSON válido, mesmo com falha.
 * Isso evita os erros "Erro de conexão" / "Erro ao criar conversa" no
 * frontend, que aconteciam em hospedagens como InfinityFree quando o PHP
 * emitia warnings (sessão) ou as tabelas ainda não existiam.
 */
@session_start();
require_once dirname(__DIR__, 2) . '/app/config/config.php';

// Evita que warnings/notices do PHP "sujem" a resposta JSON
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING & ~E_NOTICE);
ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Descarta qualquer saída indesejada do buffer e imprime um JSON limpo
function responderJson($dados) {
    while (ob_get_level() > 0) ob_end_clean();
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

// Cria as tabelas do histórico de chat caso ainda não existam (idempotente).
// Resolve sozinho o caso de o banco do InfinityFree não ter as tabelas
// chat_conversas / chat_mensagens criadas.
function garantirTabelasChat($conn) {
    $tabelas = [
        "CREATE TABLE IF NOT EXISTS chat_conversas (
            id INT NOT NULL AUTO_INCREMENT,
            usuario_id INT NOT NULL,
            titulo VARCHAR(120) NOT NULL DEFAULT 'Nova conversa',
            criado_em TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS chat_mensagens (
            id INT NOT NULL AUTO_INCREMENT,
            conversa_id INT NOT NULL,
            remetente ENUM('user','bot') NOT NULL DEFAULT 'user',
            texto MEDIUMTEXT NULL,
            imagem LONGTEXT NULL,
            criado_em TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_conversa (conversa_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    foreach ($tabelas as $sql) {
        try {
            $conn->exec($sql);
        } catch (Throwable $e) {
            // Se o usuário não tem permissão de CREATE, apenas ignora:
            // o problema será reportado no fluxo de cada ação.
        }
    }
}

$acao = $_GET['acao'] ?? $_POST['acao'] ?? '';

// Exige login para histórico (usuário precisa estar autenticado)
$usuario_id = isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : 0;
if (!$usuario_id) {
    responderJson(['erro' => 'login', 'mensagem' => 'Faça login para salvar seu histórico de conversas.']);
}

switch ($acao) {

    case 'listar_conversas':
        try {
            // Garante as tabelas (caso ainda não existam no host)
            garantirTabelasChat($conn);
            $stmt = $conn->prepare("SELECT id, titulo, criado_em FROM chat_conversas WHERE usuario_id = ? ORDER BY criado_em DESC");
            $stmt->execute([$usuario_id]);
            responderJson(['ok' => true, 'conversas' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Throwable $e) {
            // tabela ainda não existe ou falha de permissão -> lista vazia (sem quebrar)
            responderJson(['ok' => true, 'conversas' => []]);
        }

    case 'criar_conversa':
        try {
            // Garante as tabelas ANTES do INSERT (resolve o caso de ainda não existirem)
            garantirTabelasChat($conn);
            $stmt = $conn->prepare("INSERT INTO chat_conversas (usuario_id, titulo) VALUES (?, ?)");
            $stmt->execute([$usuario_id, 'Nova conversa']);
            $nova_id = (int) $conn->lastInsertId();
            responderJson(['ok' => true, 'conversa_id' => $nova_id, 'titulo' => 'Nova conversa']);
        } catch (Throwable $e) {
            responderJson(['ok' => false, 'erro' => 'banco', 'detalhe' => 'Não foi possível criar a conversa. Detalhe: ' . $e->getMessage()]);
        }

    case 'listar_mensagens':
        try {
            $conv_id = (int) ($_GET['conversa_id'] ?? 0);
            // Garante a conversa existe e pertence ao usuário
            $check = $conn->prepare("SELECT id FROM chat_conversas WHERE id = ? AND usuario_id = ?");
            $check->execute([$conv_id, $usuario_id]);
            if (!$check->fetchColumn()) {
                responderJson(['ok' => false, 'erro' => 'Conversa não encontrada']);
            }
            $stmt = $conn->prepare("SELECT id, remetente, texto, imagem, criado_em FROM chat_mensagens WHERE conversa_id = ? ORDER BY id ASC");
            $stmt->execute([$conv_id]);
            responderJson(['ok' => true, 'mensagens' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Throwable $e) {
            responderJson(['ok' => false, 'erro' => 'banco', 'detalhe' => $e->getMessage()]);
        }

    case 'salvar_mensagem':
        try {
            $conv_id = (int) ($_POST['conversa_id'] ?? 0);
            $remetente = ($_POST['remetente'] ?? 'user') === 'bot' ? 'bot' : 'user';
            $texto = trim($_POST['texto'] ?? '');
            $imagem = trim($_POST['imagem'] ?? ''); // data URI opcional
            // Limita tamanho do texto sem depender de mbstring
            if (function_exists('mb_strlen')) {
                if (mb_strlen($texto, 'UTF-8') > 10000) $texto = mb_substr($texto, 0, 10000, 'UTF-8');
            } elseif (strlen($texto) > 10000) {
                $texto = substr($texto, 0, 10000);
            }
            // Garante que a conversa pertence ao usuário
            $check = $conn->prepare("SELECT id FROM chat_conversas WHERE id = ? AND usuario_id = ?");
            $check->execute([$conv_id, $usuario_id]);
            if (!$check->fetchColumn()) {
                responderJson(['ok' => false, 'erro' => 'Conversa não encontrada']);
            }
            $stmt = $conn->prepare("INSERT INTO chat_mensagens (conversa_id, remetente, texto, imagem) VALUES (?, ?, ?, ?)");
            $stmt->execute([$conv_id, $remetente, $texto, $imagem]);
            responderJson(['ok' => true, 'id' => (int) $conn->lastInsertId()]);
        } catch (Throwable $e) {
            responderJson(['ok' => false, 'erro' => 'banco', 'detalhe' => $e->getMessage()]);
        }

    case 'atualizar_titulo':
        try {
            $conv_id = (int) ($_POST['conversa_id'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            if ($titulo === '') break;
            if (function_exists('mb_strlen')) {
                if (mb_strlen($titulo, 'UTF-8') > 120) $titulo = mb_substr($titulo, 0, 120, 'UTF-8');
            } elseif (strlen($titulo) > 120) {
                $titulo = substr($titulo, 0, 120);
            }
            $check = $conn->prepare("SELECT id FROM chat_conversas WHERE id = ? AND usuario_id = ?");
            $check->execute([$conv_id, $usuario_id]);
            if (!$check->fetchColumn()) {
                responderJson(['ok' => false]);
            }
            $stmt = $conn->prepare("UPDATE chat_conversas SET titulo = ? WHERE id = ?");
            $stmt->execute([$titulo, $conv_id]);
            responderJson(['ok' => true]);
        } catch (Throwable $e) {
            responderJson(['ok' => false]);
        }

    case 'deletar_conversa':
        try {
            $conv_id = (int) ($_POST['conversa_id'] ?? 0);
            $check = $conn->prepare("SELECT id FROM chat_conversas WHERE id = ? AND usuario_id = ?");
            $check->execute([$conv_id, $usuario_id]);
            if ($check->fetchColumn()) {
                $conn->prepare("DELETE FROM chat_mensagens WHERE conversa_id = ?")->execute([$conv_id]);
                $conn->prepare("DELETE FROM chat_conversas WHERE id = ?")->execute([$conv_id]);
            }
            responderJson(['ok' => true]);
        } catch (Throwable $e) {
            responderJson(['ok' => false]);
        }
}

responderJson(['ok' => false, 'erro' => 'Ação inválida']);