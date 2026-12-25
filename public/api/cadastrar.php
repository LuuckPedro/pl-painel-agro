
<?php

header('Content-Type: application/json; charset=utf-8');

function resposta(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    resposta(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

$dados = json_decode(file_get_contents('php://input'), true);

if (!is_array($dados)) {
    resposta(400, ['sucesso' => false, 'mensagem' => 'Dados inválidos.']);
}

$nome = trim($dados['nome'] ?? '');
$login = trim($dados['login'] ?? '');
$email = trim($dados['email'] ?? '');
$senha = $dados['senha'] ?? '';

if (!is_string($nome) || !is_string($login) ||
    !is_string($email) || !is_string($senha)) {
    resposta(400, ['sucesso' => false, 'mensagem' => 'Dados inválidos.']);
}

if ($nome === '' || mb_strlen($nome) > 150) {
    resposta(422, ['sucesso' => false, 'mensagem' => 'Informe um nome válido.']);
}

if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $login)) {
    resposta(422, ['sucesso' => false, 'mensagem' => 'O login deve ter de 3 a 50 caracteres: letras, números, ponto, hífen ou underline.']);
}

if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    resposta(422, ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.']);
}

if (strlen($senha) < 8 || strlen($senha) > 72) {
    resposta(422, ['sucesso' => false, 'mensagem' => 'A senha deve ter entre 8 e 72 bytes.']);
}

try {
    require __DIR__ . '/conexao.php';

    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    $sql = "INSERT INTO usuarios (nome, login, email, senha_hash)
            VALUES (:nome, :login, :email, :senha_hash)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':nome' => $nome,
        ':login' => $login,
        ':email' => $email,
        ':senha_hash' => $senhaHash
    ]);

    resposta(201, [
        'sucesso' => true,
        'mensagem' => 'Cadastro realizado com sucesso!',
        'usuario_id' => (int) $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        resposta(409, [
            'sucesso' => false,
            'mensagem' => 'Este login ou e-mail já está cadastrado.'
        ]);
    }

    error_log('Erro no cadastro: ' . $e->getMessage());

    resposta(500, [
        'sucesso' => false,
        'mensagem' => 'Não foi possível realizar o cadastro.'
    ]);
}
