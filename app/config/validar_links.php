<?php
/**
 * SEGURANÇA NOS CONTEÚDOS
 * Bloqueia a publicação de links externos em comentários e receitas.
 * 
 * @param string $texto Texto a ser verificado
 * @return bool true se contém link externo, false se não contém
 */
function contemLinkExterno($texto) {
    // Padrões de links externos comuns
    $padroes = [
        // URLs completas com protocolo
        '/https?:\/\/[^\s]+/i',
        // URLs com www
        '/www\.[^\s]+/i',
        // URLs com domínio comum
        '/[a-z0-9-]+\.(com|net|org|io|br|info|xyz|site|online|store|blog|dev|app|me|tv|cc|co|us|uk|ru|cn|jp|de|fr|es|it|pt)(\/[^\s]*)?/i',
        // Links com formato de e-mail (para evitar spam)
        '/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i',
        // Links encurtados comuns
        '/bit\.ly\/[^\s]+/i',
        '/tinyurl\.com\/[^\s]+/i',
        '/goo\.gl\/[^\s]+/i',
        '/is\.gd\/[^\s]+/i',
        '/t\.co\/[^\s]+/i',
        // Protocolos de mensagem
        '/whatsapp\.com\/[^\s]+/i',
        '/wa\.me\/[^\s]+/i',
        '/t\.me\/[^\s]+/i',
        '/discord\.gg\/[^\s]+/i',
        // IPs como links
        '/\b\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}(:\d+)?\b/',
    ];

    foreach ($padroes as $padrao) {
        if (preg_match($padrao, $texto)) {
            return true;
        }
    }

    return false;
}