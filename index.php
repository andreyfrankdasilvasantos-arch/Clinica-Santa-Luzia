<?php

require_once 'inc.php';

if (!empty($_SESSION['u'])) {
    header('Location: painel.php');
    exit;
}

$erro = '';
const MAX_TENTATIVAS = 5;
const MIN_BLOQUEIO = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senhaDigitada = substr($_POST['senha'] ?? '', 0, 32);

    $func = lista("SELECT * FROM funcionarios WHERE email = ?", [$email])[0] ?? null;

    if ($func && $func['bloqueado_ate'] && strtotime($func['bloqueado_ate']) > time()) {
        $minutos = ceil((strtotime($func['bloqueado_ate']) - time()) / 60);
        $erro = 'Acesso bloqueado por excesso de tentativas. Tente novamente em ' . $minutos . ' min ou procure o administrador.';

    } elseif ($func && password_verify($senhaDigitada, $func['senha'])) {

        if ($func['status'] !== 'Ativo') {
            $erro = 'Funcionário inativo. Procure o administrador.';
        } else {

            $pdo->prepare("UPDATE funcionarios SET tentativas_login=0, bloqueado_ate=NULL, ultimo_acesso=? WHERE id=?")
                ->execute([date('Y-m-d H:i:s'), $func['id']]);

            session_regenerate_id(true);

            $_SESSION['u'] = [
                'id' => $func['id'],
                'nome' => $func['nome'],
                'cargo_id' => (int)$func['cargo_id']
            ];

            header('Location: painel.php');
            exit;
        }

    } else {
        $erro = 'E-mail ou senha incorretos.';

        if ($func) {
            $tentativas = (int)$func['tentativas_login'] + 1;

            if ($tentativas >= MAX_TENTATIVAS) {

                $bloqueioAte = date('Y-m-d H:i:s', time() + MIN_BLOQUEIO * 60);
                $pdo->prepare("UPDATE funcionarios SET tentativas_login=0, bloqueado_ate=? WHERE id=?")
                    ->execute([$bloqueioAte, $func['id']]);

                $erro = 'Muitas tentativas incorretas. Acesso bloqueado por ' . MIN_BLOQUEIO . ' minutos.';
            } else {
                $pdo->prepare("UPDATE funcionarios SET tentativas_login=? WHERE id=?")
                    ->execute([$tentativas, $func['id']]);

                $restam = MAX_TENTATIVAS - $tentativas;
                if ($restam <= 2) {
                    $erro .= ' Restam ' . $restam . ' tentativa(s).';
                }
            }
        }
    }
}

head('Acesso ao sistema', 'Entre com as credenciais cadastradas pelo administrador.');

if ($erro) {
    echo '<div class="aviso erro">' . e($erro) . '</div>';
}

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>Login</legend>';
echo csrf();
echo campo('E-mail', 'email', '', 'required maxlength="100"', true, 'email');
echo campo('Senha', 'senha', '', 'required maxlength="32"', true, 'password');
echo '<div class="acoes span-2"><button class="btn btn-primario">Entrar</button></div>';
echo '</fieldset>';
echo '</form>';

foot();
