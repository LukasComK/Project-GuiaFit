<?php
// 1. Inicia a sessão para poder acessá-la.
session_start();

// 2. Remove todas as variáveis da sessão.
session_unset();

// 3. Destrói a sessão por completo.
session_destroy();

// 4. Redireciona o usuário de volta para a página inicial.
// O caminho '../../' sobe dois níveis de diretório (de /app/Login/ para a raiz).
header("Location: ../../index.php");
exit(); // Garante que o script pare de ser executado após o redirecionamento.
?>
