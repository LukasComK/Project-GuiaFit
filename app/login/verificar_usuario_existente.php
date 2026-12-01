<?php
/**
 * VERIFICAÇÃO DE DUPLICIDADE DE USUÁRIO
 * -----------------------------------------------------------
 * Centraliza a checagem de campos que NÃO podem ser duplicados
 * (email, cpf e crn), para que os cadastros de cliente e
 * nutricionista usem a MESMA lógica e emitam a MESMA tela de erro.
 *
 * Uso:
 *   require_once 'verificar_usuario_existente.php';
 *   $dup = verificarUsuarioDuplicado($conn, $email, $cpf, $crn);
 *   if ($dup) { header(... status.php ... tipo=erro&desc=... ); }
 *
 * Retorno:
 *   null                    -> nenhum campo duplicado
 *   ['campo' => 'email', 'desc' => 'O e-mail informado já está cadastrado em nosso sistema.']
 *   (e assim por diante para 'cpf' e 'crn')
 */
function verificarUsuarioDuplicado($conn, $email, $cpf, $crn = null) {
    // Monta a condição: sempre email e cpf; crn apenas quando informado
    $condicoes = ['email = ?', 'cpf = ?'];
    $parametros = [$email, $cpf];

    if (!empty($crn)) {
        $condicoes[] = 'crn = ?';
        $parametros[] = $crn;
    }

    $sql = 'SELECT email, cpf, crn FROM usuarios WHERE ' . implode(' OR ', $condicoes) . ' LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
    $existente = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existente) {
        return null;
    }

    // Ordem de prioridade: email, depois cpf, depois crn
    if (isset($existente['email']) && $existente['email'] === $email) {
        return [
            'campo' => 'email',
            'desc' => 'O e-mail informado já está cadastrado em nosso sistema.'
        ];
    }
    if (isset($existente['cpf']) && $existente['cpf'] === $cpf) {
        return [
            'campo' => 'cpf',
            'desc' => 'O CPF informado já está cadastrado em nosso sistema.'
        ];
    }
    if (!empty($crn) && isset($existente['crn']) && $existente['crn'] === $crn) {
        return [
            'campo' => 'crn',
            'desc' => 'O CRN informado já está cadastrado em nosso sistema.'
        ];
    }

    return [
        'campo' => 'geral',
        'desc' => 'Um dos dados informados já existe no sistema.'
    ];
}