
<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Método não permitido.'
    ]);
    exit;
}

require_once '/etc/pl-painel/sessao.php';
require_once __DIR__ . '/conexao.php';

$dados = json_decode(file_get_contents('php://input'), true);

if (!is_array($dados)) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Dados inválidos.'
    ]);
    exit;
}

$login = $dados['login'] ?? '';
$senha = $dados['senha'] ?? '';

if (
    !is_string($login) ||
    !is_string($senha) ||
    trim($login) === '' ||
    $senha === ''
) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Informe o login e a senha.'
    ]);
    exit;
}

$login = trim($login);

try {
    $sql = "SELECT id, nome, login, email, senha_hash, status
            FROM usuarios
            WHERE login = :login OR email = :email
            LIMIT 1";

    $consulta = $pdo->prepare($sql);

    $consulta->execute([
        ':login' => $login,
        ':email' => $login
    ]);

    $usuario = $consulta->fetch();

    if (
        !$usuario ||
        $usuario['status'] !== 'ativo' ||
        !password_verify($senha, $usuario['senha_hash'])
    ) {
        http_response_code(401);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Login ou senha incorretos.'
        ]);
        exit;
    }

    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_login'] = $usuario['login'];

    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Login realizado com sucesso.',
        'redirecionar' => '/painel.php'
    ]);

} catch (PDOException $e) {
    error_log('Erro no login: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro interno. Tente novamente.'
    ]);
}
