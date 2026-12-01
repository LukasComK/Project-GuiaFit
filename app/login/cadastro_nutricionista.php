<?php
// 1. Inclui a configuração do banco de dados
require_once '../config/config.php';
require_once 'processa_upload_foto.php';
require_once 'validar_cpf.php';
require_once 'verificar_usuario_existente.php';

// 2. Garante que o script só execute com dados de formulário
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 3. Coleta e limpa os dados do formulário
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);
    $cpf = trim($_POST['cpf']);
    $telefone = trim($_POST['telefone']);
    $crn = trim($_POST['crn']);

    // 4. Validação de campos vazios
    if (empty($nome) || empty($email) || empty($senha) || empty($cpf) || empty($crn)) {
        $type = 'erro';
        $title = urlencode('Campos Incompletos');
        $desc = urlencode('Por favor, preencha todos os campos do cadastro de nutricionista.');
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }

    // 4.1 Validação do CPF
    if (!validarCPF($cpf)) {
        $type = 'erro';
        $title = urlencode('CPF Inválido');
        $desc = urlencode('O CPF informado não é válido. Verifique e tente novamente.');
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }

    // 5. VERIFICAR DUPLICATAS (email, CPF e CRN) — lógica centralizada
    $duplicado = verificarUsuarioDuplicado($conn, $email, $cpf, $crn);
    if ($duplicado) {
        $type = 'erro';
        $title = urlencode('Erro no Cadastro');
        header("Location: ../status/status.php?type=$type&title=$title&desc=" . urlencode($duplicado['desc']));
        exit();
    }

    // 6. Criptografa a senha
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    // 7. Prepara a instrução SQL para inserir um nutricionista
    $sql_insert = "INSERT INTO usuarios (nome, email, senha, tipo, cpf, telefone, crn) VALUES (?, ?, ?, ?, ?, ?, ?)";

    try {
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->execute([$nome, $email, $senhaHash, 'nutricionista', $cpf, $telefone, $crn]);
        $usuario_id = $conn->lastInsertId();

        // --- PROCESSAR UPLOAD DA FOTO DE PERFIL (OPCIONAL) ---
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
            $resultado_upload = processarUploadFotoPerfil($_FILES['foto_perfil'], $usuario_id);
            if ($resultado_upload['sucesso']) {
                $sql_foto = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
                $stmt_foto = $conn->prepare($sql_foto);
                $stmt_foto->execute([$resultado_upload['caminho'], $usuario_id]);
            } else {
                // Se o upload falhar, exclui o usuário criado e mostra erro
                $sql_delete = "DELETE FROM usuarios WHERE id = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->execute([$usuario_id]);

                $type = 'erro';
                $title = urlencode('Erro no Upload');
                $desc = urlencode($resultado_upload['erro']);
                header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
                exit();
            }
        }

        // 8. Se o INSERT deu certo, prepara a mensagem de sucesso
        $type = 'sucesso';
        $title = urlencode('Cadastro de Nutricionista Concluído!');
        $desc = urlencode('Sua conta foi criada com sucesso. Agora você já pode acessar o painel.');
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();

    } catch (PDOException $e) {
        $type = 'erro';
        $title = urlencode('Erro no Servidor');
        $desc = urlencode('Não foi possível processar seu cadastro. Erro: ' . $e->getMessage());
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }
} else {
    header("Location: ../index.php");
    exit();
}