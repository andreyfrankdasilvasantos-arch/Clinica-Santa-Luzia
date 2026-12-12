<?php

$host = '127.0.0.1';
$banco = 'clinica';
$usuario = 'root';
$senha = '';

$dsn = "mysql:host=$host;dbname=$banco;charset=utf8mb4";

$opcoes = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {
    $pdo = new PDO($dsn, $usuario, $senha, $opcoes);

    $pdo->exec("SET time_zone = '-03:00'");
} catch (PDOException $erro) {
    error_log("Erro na conexão: " . $erro->getMessage());
    die("Falha ao conectar ao banco de dados. Verifique se o MySQL está rodando.");
}

try {
    $coluna = $pdo->query("SHOW COLUMNS FROM funcionarios LIKE 'bloqueado_ate'")->fetch();

    if (!$coluna) {
        $pdo->exec("ALTER TABLE funcionarios
                    ADD COLUMN tentativas_login TINYINT NOT NULL DEFAULT 0,
                    ADD COLUMN bloqueado_ate DATETIME NULL,
                    ADD COLUMN ultimo_acesso DATETIME NULL");
    }
} catch (PDOException $erro) {
    error_log("Atualização do banco: " . $erro->getMessage());
}

try {
    $coluna = $pdo->query("SHOW COLUMNS FROM atendimentos LIKE 'status'")->fetch();
    $tipo = $coluna['Type'] ?? '';

    if (strpos($tipo, 'cancelado') === false) {
        $pdo->exec("ALTER TABLE atendimentos
                    MODIFY status ENUM('aguardando_triagem','aguardando_consulta','finalizado','cancelado')
                    NOT NULL DEFAULT 'aguardando_triagem'");
    }
} catch (PDOException $erro) {
    error_log("Atualização do banco: " . $erro->getMessage());
}
