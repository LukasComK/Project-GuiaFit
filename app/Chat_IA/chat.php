<?php
/**
 * CHAT IA — GuiaFit (Integração OpenRouter + Visão de Imagem)
 * -----------------------------------------------------------
 * Recebe:  $_POST['message'] (texto)
 *          $_POST['imagem']  (opcional — data URI base64, ex: data:image/jpeg;base64,...)
 * Retorna: JSON com a resposta da IA.
 */

// Carrega a configuração da OpenRouter
require_once dirname(__DIR__, 2) . '/app/config/openrouter_config.php';

// Evita que warnings/notices do PHP "sujem" a resposta JSON
// (problema comum em hospedagens como InfinityFree, que quebra o response.json())
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING & ~E_NOTICE);
ob_start();

// Garante resposta em JSON para facilitar o tratamento no frontend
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

if (OPENROUTER_API_KEY === '') {
    http_response_code(503);
    responderJson(['reply' => 'Assistente IA indisponível. Configure OPENROUTER_API_KEY no ambiente do servidor.']);
}

/**
 * Envia requisição HTTP POST JSON para a OpenRouter.
 * Tenta cURL primeiro; se a extensão não estiver disponível (comum em
 * hospedagens como InfinityFree), usa file_get_contents com stream context.
 * Retorna array [status_code, body_ou_erro].
 */
function requisitarOpenRouter($url, $dados) {
    $json = json_encode($dados);
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENROUTER_API_KEY,
        'HTTP-Referer: http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        'X-Title: GuiaFit'
    ];

    // Caminho 1: cURL (mais confiável quando disponível)
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        // Timeouts curtos: no InfinityFree (plano free) processos PHP longos
        // estouram a cota de CPU e o host passa a responder 403 em tudo.
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        $resposta = curl_exec($ch);
        $erro = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($erro) return [0, 'curl: ' . $erro];
        return [$code, $resposta];
    }

    // Caminho 2 (fallback para servidores sem cURL): stream context
    if (ini_get('allow_url_fopen')) {
        $contexto = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => implode("\r\n", $headers),
                'content' => $json,
                'timeout' => 25,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $resposta = @file_get_contents($url, false, $contexto);
        if ($resposta === false) {
            return [0, 'file_get_contents falhou (sem cURL e sem allow_url_fopen)'];
        }
        // Estima o código HTTP
        $code = 200;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $code = (int) $m[1];
        }
        return [$code, $resposta];
    }

    return [0, 'Este servidor não permite chamadas HTTP externas (sem cURL e sem allow_url_fopen).'];
}

$user_message = trim($_POST['message'] ?? '');
$imagem_data  = trim($_POST['imagem'] ?? ''); // data URI base64 opcional
$modo_titulo  = isset($_POST['gerar_titulo']) && $_POST['gerar_titulo'] === '1';

// Modo especial: gera apenas um título curto para a conversa (não usa o system prompt completo)
if ($modo_titulo) {
    if ($user_message === '') {
        responderJson(['reply' => 'Conversa']);
    }
    $prompt_titulo = "Crie um título curto e descritivo (máximo 45 caracteres, sem aspas, sem pontuação final) para uma conversa sobre o assunto: " . $user_message;
    $dados = [
        'model' => OPENROUTER_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => 'Você gera títulos curtos em português. Responda apenas com o título, sem aspas nem explicações.'],
            ['role' => 'user', 'content' => $prompt_titulo]
        ],
        'max_tokens' => 30
    ];
    list($code_titulo, $resp_titulo) = requisitarOpenRouter(OPENROUTER_BASE_URL . '/chat/completions', $dados);
    $r = json_decode($resp_titulo, true);
    $titulo = $r['choices'][0]['message']['content'] ?? '';
    $titulo = trim(preg_replace('/["\']+/', '', $titulo));
    // Limita o título sem depender de mbstring (pode faltar no InfinityFree)
    if (function_exists('mb_strlen')) {
        if (mb_strlen($titulo, 'UTF-8') > 50) $titulo = mb_substr($titulo, 0, 50, 'UTF-8');
    } elseif (strlen($titulo) > 50) {
        $titulo = substr($titulo, 0, 50);
    }
    if ($titulo === '') $titulo = 'Conversa';
    responderJson(['reply' => $titulo]);
}

if ($user_message === '' && $imagem_data === '') {
    responderJson(['reply' => 'Por favor, digite uma mensagem ou envie uma imagem.']);
}

// System prompt: IA especialista em nutrição/receitas do GuiaFit
// Escopo ESTRICTO: a IA responde APENAS sobre receitas, alimentação saudável e nutrição.
$system_prompt = "Você é a \"IA GuiaFit\", assistente especialista em nutrição, " .
    "alimentação saudável e receitas fit de uma plataforma chamada GuiaFit. " .
    "Responda sempre em português do Brasil, de forma amigável, clara e objetiva. " .
    "Quando o usuário enviar uma imagem (ex.: foto de um prato, ingredientes ou rótulo), " .
    "analise a imagem e dê dicas nutricionais, avalie a refeição se fizer sentido, " .
    "sugira receitas fit e faça observações úteis. " .
    "REGRA ABSOLUTA — ESCOPO EXCLUSIVO: você DEVE responder EXCLUSIVAMENTE sobre receitas fit, " .
    "alimentação saudável, nutrição, ingredientes, dietas, planos de refeições, hábitos " .
    "alimentários saudáveis e qualquer outro tema diretamente ligado à comida saudável e à nutrição. " .
    "Está terminantemente proibido atender pedidos fora deste escopo, entre eles: política, " .
    "economia, tecnologia, programação ou código, esportes, sexo, violência, jogos de azar, " .
    "redação de textos escolares, literários ou académicos, resolução de deveres de outras " .
    "matérias, traduções de temas alheios à comida, notícias, piadas ou qualquer outro assunto " .
    "que não seja sobre alimentação, comida saudável ou nutrição. " .
    "Se o usuário insistir em um tema fora do escopo, responda com educação que sua única função " .
    "é ajudar com receitas, alimentação saudável e nutrição, e ofereça voltar a esse tema. " .
    "IMPORTANTE: você é uma IA e pode cometer erros. Em respostas que envolvam conselhos de saúde, " .
    "dieta, restricções alimentares, condições médicas ou receitas personalizadas, sempre adicione " .
    "no final uma linha curta lembrando o usuário de validar com um nutricionista do GuiaFit, ex.: " .
    "\"Recomendo validar com um nutricionista do GuiaFit para o seu caso.\" ou " .
    "\"Consulte um nutricionista para uma orientação personalizada.\". " .
    "Seja conciso (máx. ~250 palavras).";

// Monta o conteúdo da mensagem do usuário (pode ser multimodal)
$conteudo_usuario = [];

if ($imagem_data !== '') {
    // Valida se parece um data URI de imagem
    if (preg_match('~^data:image/(jpeg|png|webp|gif);base64,~i', $imagem_data)) {
        $conteudo_usuario[] = [
            'type' => 'image_url',
            'image_url' => ['url' => $imagem_data]
        ];
    }
}

if ($user_message !== '') {
    $conteudo_usuario[] = ['type' => 'text', 'text' => $user_message];
}

if (empty($conteudo_usuario)) {
    responderJson(['reply' => 'Não foi possível processar a imagem. Tente enviar uma foto JPEG, PNG ou WEBP.']);
}

// Monta o corpo da requisição para OpenRouter
// Modelos a provar: primeiro o da configuração, depois alternativas gratuitas.
// Si um modelo gratuito devolve 429 (límite de peticiones do modelo) ou erro
// 400/401 (retirado/demasiada demanda), o chat prova o siguiente automáticamente.
$modelos_ia = [
    OPENROUTER_MODEL,
    'google/gemma-4-31b-it:free',
    'nvidia/nemotron-nano-12b-v2-vl:free',
    'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free',
    'openrouter/free'
];

$respuesta_ia   = '';
$detalhe_erro   = '';
$cod_ultimo     = 0;
$houbo_429      = false;
$houbo_key_err  = false;

foreach ($modelos_ia as $modelo) {
    $dados = [
        'model' => $modelo,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $conteudo_usuario]
        ],
        'max_tokens' => 600
    ];

    list($http_code, $response) = requisitarOpenRouter(OPENROUTER_BASE_URL . '/chat/completions', $dados);
    $cod_ultimo = $http_code;

    if ($http_code === 0) {
        $detalhe_erro = 'Conexão: ' . $response;
        continue; // tenta co seguinte modelo
    }
    if ($http_code === 429) {
        $houbo_429 = true;
        continue;
    }
    if ($http_code === 401 || $http_code === 403) {
        $houbo_key_err = true;
        continue;
    }
    if ($http_code >= 400) {
        $result_parcial = json_decode($response, true);
        $detalhe_erro = $result_parcial['error']['message'] ?? $result_parcial['message'] ?? ('HTTP ' . $http_code);
        continue;
    }

    // 2xx: intentamos ler o contido
    $result_parcial = json_decode($response, true);
    if (isset($result_parcial['choices'][0]['message']['content'])) {
        $respuesta_ia = $result_parcial['choices'][0]['message']['content'];
        break;
    }
    $detalhe_erro = 'Respuesta vacía de ' . $modelo;
}

if ($respuesta_ia !== '') {
    responderJson(['reply' => $respuesta_ia]);
}

// Todos os modelos devolveron 429 — a cota gratuita está esgotada agora mesmo
if ($houbo_429) {
    responderJson(['reply' => 'Ufa! Todos os modelos gratuitos da IA estão saturados no momento (límite de peticiones). Espera un par de minutos e tenta de novo.']);
}

if ($houbo_key_err) {
     responderJson(['reply' => 'A chave de IA não está configurada ou é inválida. Verifique OPENROUTER_API_KEY no ambiente do servidor.']);
}

if ($cod_ultimo === 0) {
    responderJson(['reply' => 'Desculpe, não consegui conectar à IA no momento. Detalhe: ' . $detalhe_erro]);
}

if ($detalhe_erro !== '') {
    responderJson(['reply' => 'Desculpe, a IA não conseguiu responder agora. Detalhe: ' . $detalhe_erro]);
}

responderJson(['reply' => 'Desculpe, a IA não retornou uma resposta. Tente novamente.']);

