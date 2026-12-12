<?php

require_once 'conexao.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST['nome'] ?? '');
    $sobrenome = trim($_POST['sobrenome'] ?? '');
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $genero = trim($_POST['genero'] ?? '');
    $cpf = trim($_POST['CPF'] ?? '');
    $cargo = trim($_POST['cargo'] ?? '');
    $orgao_emissor = trim($_POST['orgao'] ?? '');
    $UF = trim($_POST['UF'] ?? '');
    $numero_conselho = trim($_POST['numero_conselho'] ?? '');
    $cns = trim($_POST['CNS'] ?? '');
    $celular = trim($_POST['celular'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $status = trim($_POST['status'] ?? '');
    $data_cadastro = trim($_POST['data'] ?? '');

    if (
    empty($nome) ||
    empty($sobrenome) ||
    empty($data_nascimento) ||
    empty($genero) ||
    empty($cpf) ||
    empty($cargo) ||
    empty($numero_conselho) ||
    empty($cns) ||
    empty($celular) ||
    empty($email) ||
    empty($senha)
) {
    die("Erro: Por favor, preencha todos os campos obrigatórios.");
}

    try {

    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    $sql = "INSERT INTO funcionarios (
    nome,
    sobrenome,
    data_nascimento,
    genero,
    cpf,
    cargo,
    numero_conselho,
    cns,
    celular,
    email,
    senha,
    data_cadastro
) VALUES (
    :nome,
    :sobrenome,
    :data_nascimento,
    :genero,
    :cpf,
    :cargo,
    :numero_conselho,
    :cns,
    :celular,
    :email,
    :senha,
    :data_cadastro
)";
    $stmt = $pdo->prepare($sql);

    $stmt->execute([
    ':nome' => $nome,
    ':sobrenome' => $sobrenome,
    ':data_nascimento' => $data_nascimento,
    ':genero' => $genero,
    ':cpf' => $cpf,
    ':cargo' => $cargo,
    ':numero_conselho' => $numero_conselho,
    ':cns' => $cns,
    ':celular' => $celular,
    ':email' => $email,
    ':senha' => $senha_hash,
    ':data_cadastro' => $data_cadastro
]);
    header("Location: administrativo.html");
        exit();

    } catch (PDOException $e) {
        echo "Erro ao cadastrar funcionário: " . htmlspecialchars($e->getMessage());
    }

} else {

    header("Location: administrativo.html");
    exit();
}
?>
