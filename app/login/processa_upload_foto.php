<?php
/**
 * PROCESSADOR DE UPLOAD DE FOTO DE PERFIL
 * 
 * Validações:
 * - Apenas formatos de imagem (jpg, jpeg, png, gif, webp)
 * - Tamanho máximo: 25MB
 * - Salva na pasta app/assets/fotos_perfil/
 * 
 * Retorna: array com 'sucesso' e 'caminho' ou 'erro'
 */

// Helper centralizado de validação de imagem (aceita JPG/PNG/GIF/WEBP)
require_once dirname(__DIR__) . '/config/validar_imagem.php';

function processarUploadFotoPerfil($arquivo, $usuario_id) {
    // Verifica se o arquivo foi enviado sem erros
    if (!isset($arquivo) || $arquivo['error'] !== UPLOAD_ERR_OK) {
        return ['sucesso' => false, 'erro' => 'Erro no upload do arquivo.'];
    }

    // Verifica se é um upload real (não via POST)
    if (!is_uploaded_file($arquivo['tmp_name'])) {
        return ['sucesso' => false, 'erro' => 'Arquivo inválido.'];
    }

    // --- VALIDAÇÃO DO TAMANHO (máx 25MB) ---
    $tamanho_maximo = 25 * 1024 * 1024; // 25MB em bytes
    if ($arquivo['size'] > $tamanho_maximo) {
        return ['sucesso' => false, 'erro' => 'A imagem excede o tamanho máximo de 25MB.'];
    }

    // --- VALIDAÇÃO DO TIPO DE ARQUIVO (helper centralizado) ---
    $extensao_final = validarImagemUpload($arquivo);
    if ($extensao_final === null) {
        return ['sucesso' => false, 'erro' => 'Formato de imagem não suportado. Use JPG, PNG, GIF ou WEBP.'];
    }

    // --- CRIA A PASTA SE NÃO EXISTIR ---
    $pasta_destino = dirname(__DIR__, 2) . '/app/assets/fotos_perfil/';
    if (!is_dir($pasta_destino)) {
        mkdir($pasta_destino, 0755, true);
    }

    // --- GERA NOME ÚNICO PARA O ARQUIVO ---
    $nome_arquivo = 'perfil_' . $usuario_id . '_' . time() . '_' . uniqid() . '.' . $extensao_final;
    $caminho_completo = $pasta_destino . $nome_arquivo;

    // --- MOVE O ARQUIVO PARA O DESTINO ---
    if (!move_uploaded_file($arquivo['tmp_name'], $caminho_completo)) {
        return ['sucesso' => false, 'erro' => 'Falha ao salvar a imagem. Tente novamente.'];
    }

    // Caminho relativo para salvar no banco
    $caminho_relativo = 'app/assets/fotos_perfil/' . $nome_arquivo;

    return ['sucesso' => true, 'caminho' => $caminho_relativo];
}