<?php

require_once 'inc.php';
auth();

$id = (int)$_SESSION['u']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $celular = trim($_POST['celular'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('E-mail inválido.', 'perfil.php');
    }

    $tamanhoCelular = strlen(soNum($celular));
    if ($tamanhoCelular < 10 || $tamanhoCelular > 11) {
        flash('Celular inválido. Use DDD + número.', 'perfil.php');
    }

    try {
        $pdo->prepare("UPDATE funcionarios SET email=?, celular=? WHERE id=?")
            ->execute([$email, $celular, $id]);
        flash('Dados de contato atualizados!', 'perfil.php');
    } catch (PDOException $erro) {
        flash('Este e-mail já está em uso por outro funcionário.', 'perfil.php');
    }
}

$func = lista("SELECT f.*, c.nome cargo, es.nome uf
               FROM funcionarios f
               JOIN cargo c ON c.id = f.cargo_id
               LEFT JOIN estados es ON es.id = f.estado_id
               WHERE f.id = ?", [$id])[0];

head('Meu perfil', 'Confira seus dados. Para alterar cargo, CPF ou CNS, fale com o administrador.');

function linha($titulo, $valor) {
    return '<div><b>' . $titulo . ':</b> ' . e($valor) . '</div>';
}

if ($func['orgao'] === 'Nenhum') {
    $conselho = 'Não se aplica';
} else {
    $conselho = $func['orgao'] . ' ' . $func['numero_conselho'];
    if ($func['uf']) {
        $conselho .= ' / ' . $func['uf'];
    }
}

if ($func['ultimo_acesso']) {
    $ultimoAcesso = date('d/m/Y H:i', strtotime($func['ultimo_acesso']));
} else {
    $ultimoAcesso = 'Primeiro acesso';
}

echo '<fieldset>';
echo '<legend>Dados cadastrais</legend>';
echo '<div class="resumo">';
echo linha('Nome', $func['nome'] . ' ' . $func['sobrenome']);
echo linha('Cargo', $func['cargo']);
echo linha('CPF', $func['cpf']);
echo linha('CNS', $func['cns']);
echo linha('Nascimento', dt($func['data_nascimento']));
echo linha('Cadastrado em', dt($func['data_cadastro']));
echo linha('Conselho', $conselho);
echo linha('Último acesso', $ultimoAcesso);
echo '</div>';
echo '</fieldset>';

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>Contato</legend>';
echo csrf();
echo campo('Celular', 'celular', $func['celular'], 'required type="tel"');
echo campo('E-mail', 'email', $func['email'], 'required maxlength="100"', false, 'email');
echo botoes('Salvar contato');
echo '</fieldset>';
echo '</form>';

echo '<p><a class="link" href="senha.php">Alterar minha senha →</a></p>';

foot();
