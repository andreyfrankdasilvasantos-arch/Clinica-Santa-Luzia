<?php

require_once 'inc.php';
auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $func = lista("SELECT senha FROM funcionarios WHERE id=?", [$_SESSION['u']['id']])[0];

    $senhaAtual = substr($_POST['atual'] ?? '', 0, 32);
    $senhaNova = $_POST['nova'] ?? '';
    $confirmacao = $_POST['conf'] ?? '';

    if (!password_verify($senhaAtual, $func['senha'])) {
        flash('Senha atual incorreta.', 'senha.php');
    }

    if (strlen($senhaNova) < 6 || strlen($senhaNova) > 32) {
        flash('A nova senha deve ter de 6 a 32 caracteres.', 'senha.php');
    }

    if ($senhaNova !== $confirmacao) {
        flash('A confirmação não confere com a nova senha.', 'senha.php');
    }

    $senhaCriptografada = password_hash($senhaNova, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE funcionarios SET senha=? WHERE id=?")
        ->execute([$senhaCriptografada, $_SESSION['u']['id']]);

    flash('Senha alterada com sucesso!', 'painel.php');
}

head('Alterar senha', 'Use de 6 a 32 caracteres. Campos com <span class="obrig">*</span> são obrigatórios.');

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>Nova senha</legend>';
echo csrf();
echo campo('Senha atual', 'atual', '', 'required maxlength="32"', true, 'password');
echo campo('Nova senha', 'nova', '', 'required maxlength="32" minlength="6"', false, 'password');
echo campo('Confirmar nova senha', 'conf', '', 'required maxlength="32"', false, 'password');
echo botoes('Alterar senha');
echo '</fieldset>';
echo '</form>';

foot();
