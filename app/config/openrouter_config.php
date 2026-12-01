<?php
// Credenciais e opções do OpenRouter são lidas do ambiente do servidor.
$openRouterApiKey = getenv('OPENROUTER_API_KEY');
$openRouterModel = getenv('OPENROUTER_MODEL');
$openRouterBaseUrl = getenv('OPENROUTER_BASE_URL');

define('OPENROUTER_API_KEY', $openRouterApiKey === false ? '' : trim($openRouterApiKey));
define(
    'OPENROUTER_MODEL',
    ($openRouterModel === false || trim($openRouterModel) === '')
        ? 'qwen/qwen3.8-27b:free'
        : trim($openRouterModel)
);
define(
    'OPENROUTER_BASE_URL',
    rtrim(
        ($openRouterBaseUrl === false || trim($openRouterBaseUrl) === '')
            ? 'https://openrouter.ai/api/v1'
            : trim($openRouterBaseUrl),
        '/'
    )
);
?>