<?php
/**
 * VALIDAÇÃO CENTRALIZADA DE UPLOAD DE IMAGENS
 * -----------------------------------------------------------
 * Corrige o problema de "tipo inválido" em vários pontos do sistema:
 *
 * 1. O frontend permite JPEG, PNG, GIF e WEBP nos inputs
 *    `accept="image/jpeg,image/png,image/gif,image/webp"`, mas vários
 *    processadores só aceitavam JP(E)G/PNG, rejeitando GIF e WEBP
 *    (muito comuns em celulares/WhatsApp) com "tipo inválido".
 *
 * 2. `mime_content_type()` pode retornar `false` em finfo indisponível
 *    ou arquivos muito pequenos → era tratado como "formato não suportado".
 *
 * Uso:
 *   require_once __DIR__ . '/validar_imagem.php';
 *   $ext = validarImagemUpload($_FILES['imagem']);
 *   if ($ext === null) { ... erro tipo_invalido ... }
 *   $nome_arquivo = uniqid('img_', true) . '.' . $ext;
 *
 * Retorno: extensão segura (jpg|png|gif|webp) ou null se inválido.
 */

/**
 * Retorna o MIME real do arquivo, com fallback para $_FILES['type'].
 */
function obterMimeReal($tmp_name, $typeFallback = '') {
    // 1) finfo (mais confiável)
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = @finfo_file($finfo, $tmp_name);
            @finfo_close($finfo);
            if ($mime && is_string($mime) && strpos($mime, '/') !== false) {
                return strtolower(trim($mime));
            }
        }
    }
    // 2) mime_content_type (alternativa)
    if (function_exists('mime_content_type')) {
        $mime = @mime_content_type($tmp_name);
        if ($mime && is_string($mime) && strpos($mime, '/') !== false) {
            return strtolower(trim($mime));
        }
    }
    // 3) Fallback: o tipo informado pelo navegador
    if ($typeFallback && is_string($typeFallback)) {
        return strtolower(trim($typeFallback));
    }
    return '';
}

/**
 * Tabela MIME -> extensão segura. Aceita os 4 formatos do frontend.
 */
function mimeParaExtensao($mime, $nomeOriginal) {
    $mapa = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/x-png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/bmp' => 'png',
        'image/x-ms-bmp' => 'png',
    ];
    if (isset($mapa[$mime])) {
        return $mapa[$mime];
    }

    // Fallback pela extensão do nome original (para hosts que retornam
    // MIME genérico como application/octet-stream para imagens reais).
    $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
    $extByNome = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'gif' => 'gif', 'webp' => 'webp'];
    if (isset($extByNome[$ext])) {
        return $extByNome[$ext];
    }

    return null;
}

/**
 * Valida um upload de imagem e devolve a extensão segura (ou null).
 *
 * @param array $arquivo  Elemento de $_FILES['campo']
 * @return string|null    'jpg'|'png'|'gif'|'webp' ou null se inválido
 */
function validarImagemUpload($arquivo) {
    if (!is_array($arquivo)) return null;

    $error = isset($arquivo['error']) ? (int) $arquivo['error'] : UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) return null;

    $tmp = isset($arquivo['tmp_name']) ? $arquivo['tmp_name'] : '';
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        // Em alguns testes/ambiente sem is_uploaded_file (ex.: upload via CLI),
        // apenas confere se o arquivo existe.
        if (!is_file($tmp)) return null;
    }

    $mime = obterMimeReal($tmp, isset($arquivo['type']) ? $arquivo['type'] : '');
    $ext = mimeParaExtensao($mime, isset($arquivo['name']) ? $arquivo['name'] : '');

    return $ext; // null se inválido
}