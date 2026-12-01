<?php
// --- LÓGICA PHP PARA RECEBER E PROCESSAR AS MENSAGENS ---

// 1. Define valores padrão
$defaultTitle = 'status da Operação';
$defaultDesc = 'Nenhuma informação para exibir.';
$defaultIcon = 'ℹ️';
$defaultTypeClass = 'info';
$defaultButtonLink = '../login/login.php';

// 2. Captura os parâmetros da URL de forma segura
$type = $_GET['type'] ?? 'info';
$title = htmlspecialchars(urldecode($_GET['title'] ?? $defaultTitle));
$description = htmlspecialchars(urldecode($_GET['desc'] ?? $defaultDesc));

// 3. Configura as variáveis (ícone, classe CSS, link do botão) com base no tipo de mensagem
if ($type === 'sucesso') {
    $icon = '✅';
    $typeClass = 'success';
    // Define um link padrão para sucesso
    $buttonLink = '../login/login.php';
} elseif ($type === 'erro') {
    $icon = '❌';
    $typeClass = 'error';
    // Define um link padrão para erro, que geralmente é voltar para a página anterior
    $buttonLink = '../login/perfil/perfil.php';
} else {
    // Caso o tipo seja 'info' ou qualquer outro
    $icon = $defaultIcon;
    $typeClass = $defaultTypeClass;
    $buttonLink = $defaultButtonLink;
}

// --- CORREÇÃO APLICADA AQUI ---
// Se um parâmetro 'return_url' foi enviado na URL,
// ele sobrescreve o link padrão definido acima.
if (isset($_GET['return_url'])) {
    $buttonLink = urldecode($_GET['return_url']);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?php echo $title; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background-color: #4a7c41; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .status-container { background: #ffffff; border-radius: 16px; padding: 40px 30px; width: 100%; max-width: 500px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); text-align: center; animation: fadeIn 0.5s ease-in-out; border-top: 5px solid #ccc; transition: border-top-color 0.3s ease, padding 0.3s ease; }
        .status-container.success { border-top-color: #4a7c41; }
        .status-container.error { border-top-color: #d9534f; }
        .status-container.info { border-top-color: #5bc0de; }
        .status-title { font-size: 28px; font-weight: 700; margin-bottom: 15px; color: #333; transition: font-size 0.3s ease; }
        .status-description { font-size: 16px; font-weight: 400; color: #555; line-height: 1.6; margin-bottom: 30px; }
        .status-icon { font-size: 50px; margin-bottom: 20px; transition: font-size 0.3s ease; }
        .btn-back { display: inline-block; margin-top: 10px; padding: 12px 24px; border-radius: 8px; color: white; text-decoration: none; font-weight: 600; transition: background-color 0.3s ease, transform 0.2s ease; }
        .btn-back:hover { transform: scale(1.05); }
        .btn-back.success { background-color: #4a7c41; }
        .btn-back.success:hover { background-color: #3a6333; }
        .btn-back.error { background-color: #d9534f; }
        .btn-back.error:hover { background-color: #c9302c; }
        .btn-back.info { background-color: #5bc0de; }
        .btn-back.info:hover { background-color: #31b0d5; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 480px) { .status-container { padding: 30px 20px; } .status-icon { font-size: 40px; } .status-title { font-size: 24px; } .status-description { font-size: 15px; } }
    </style>
</head>
<body>
    <div class="status-container <?php echo $typeClass; ?>">
        <div class="status-icon"><?php echo $icon; ?></div>
        <h1 class="status-title"><?php echo $title; ?></h1>
        <p class="status-description"><?php echo $description; ?></p>
        
        <!-- Este link agora funcionará corretamente com o valor vindo da URL -->
        <a href="<?php echo htmlspecialchars($buttonLink); ?>" class="btn-back <?php echo $typeClass; ?>">Voltar</a>
    </div>
</body>
</html>
