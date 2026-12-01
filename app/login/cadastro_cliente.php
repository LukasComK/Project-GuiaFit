<?php
require_once '../config/config.php';
require_once 'processa_upload_foto.php';
require_once 'validar_cpf.php';
require_once 'verificar_usuario_existente.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $cpf = trim($_POST['cpf']);
    $telefone = trim($_POST['telefone']);
    $senha = trim($_POST['senha']);

    // Validação para garantir que todos os campos foram preenchidos
    if (empty($nome) || empty($email) || empty($cpf) || empty($senha)) {
        $type = 'erro';
        $title = urlencode('Erro de Validação');
        $desc = urlencode('Por favor, preencha todos os campos obrigatórios.');
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }

    // Validação do CPF
    if (!validarCPF($cpf)) {
        $type = 'erro';
        $title = urlencode('CPF Inválido');
        $desc = urlencode('O CPF informado não é válido. Verifique e tente novamente.');
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }

    // VERIFICAR DUPLICATAS ANTES DE INSERIR (e-mail, CPF e CRN quando aplicável).
    // Usa a lógica centralizada (mesma tela de erro para todos os campos).
    $duplicado = verificarUsuarioDuplicado($conn, $email, $cpf);
    if ($duplicado) {
        $type = 'erro';
        $title = urlencode('Erro no Cadastro');
        $desc = urlencode($duplicado['desc']);
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }

    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    try {
        // --- PROCESSAR UPLOAD DA FOTO DE PERFIL (OPCIONAL) ---
        $foto_perfil = null;

        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Primeiro insere o usuário para obter o ID
            $sql_insert = "INSERT INTO usuarios (nome, email, senha, cpf, telefone, tipo) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->execute([$nome, $email, $senhaHash, $cpf, $telefone, 'comum']);
            $usuario_id = $conn->lastInsertId();

            // Processa o upload da foto
            $resultado_upload = processarUploadFotoPerfil($_FILES['foto_perfil'], $usuario_id);
            if ($resultado_upload['sucesso']) {
                $foto_perfil = $resultado_upload['caminho'];
                // Atualiza o usuário com o caminho da foto
                $sql_foto = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
                $stmt_foto = $conn->prepare($sql_foto);
                $stmt_foto->execute([$foto_perfil, $usuario_id]);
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
        } else {
            // Sem foto: insere com a coluna foto_perfil (null)
            $sql = "INSERT INTO usuarios (nome, email, senha, cpf, telefone, tipo, foto_perfil) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$nome, $email, $senhaHash, $cpf, $telefone, 'comum', $foto_perfil]);
        }

        $type = 'sucesso';
        $title = urlencode('Cadastro realizado!');
        $desc = urlencode('Sua conta de cliente foi criada. Agora você pode fazer o login.');
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();

    } catch (PDOException $e) {
        // Tratamento amigável de duplicados (caso de corrida/outro caso não pego)
        if ($e->getCode() == 23000) {
            $type = 'erro';
            $title = urlencode('Erro no Cadastro');
            if (strpos($e->getMessage(), 'email') !== false) {
                $desc = urlencode('Este e-mail já está cadastrado. Tente outro ou faça login.');
            } elseif (strpos($e->getMessage(), 'cpf') !== false) {
                $desc = urlencode('Este CPF já está cadastrado em outra conta.');
            } else {
                $desc = urlencode('Os dados inseridos já existem em nosso sistema.');
            }
        } else {
            $type = 'erro';
            $title = urlencode('Erro Inesperado');
            $desc = urlencode('Ocorreu um problema ao conectar com o banco de dados.');
        }
        header("Location: ../status/status.php?type=$type&title=$title&desc=$desc");
        exit();
    }
}