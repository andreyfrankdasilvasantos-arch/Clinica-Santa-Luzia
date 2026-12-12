<?php

require_once 'inc.php';
auth([1]);

$cargos = mapa("SELECT id, nome FROM cargo ORDER BY id");
$ufs = mapa("SELECT id, nome FROM estados ORDER BY nome");

const ORGAO_DO_CARGO = [3 => 'COREN', 4 => 'CRM'];

$meuId = (int)$_SESSION['u']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acao === 'status') {
        $pdo->prepare("UPDATE funcionarios SET status = IF(status='Ativo','Inativo','Ativo') WHERE id = ? AND id <> ?")
            ->execute([$id, $meuId]);
        flash('Status alterado.', 'funcionarios.php');
    }

    if ($acao === 'desbloquear') {
        $pdo->prepare("UPDATE funcionarios SET tentativas_login=0, bloqueado_ate=NULL WHERE id = ?")
            ->execute([$id]);
        flash('Acesso desbloqueado.', 'funcionarios.php');
    }

    $p = array_map('trim', $_POST);
    $voltar = 'funcionarios.php' . ($id ? "?editar=$id" : '');

    $antigo = null;
    if ($id) {
        $antigo = lista("SELECT * FROM funcionarios WHERE id=?", [$id])[0] ?? null;
        if (!$antigo) {
            flash('Funcionário não encontrado.', 'funcionarios.php');
        }
    }

    $obrigatorios = ['nome', 'sobrenome', 'data_nascimento', 'genero', 'cpf', 'cargo_id',
                     'orgao', 'cns', 'celular', 'email', 'data_cadastro'];

    foreach ($obrigatorios as $nomeCampo) {
        if (($p[$nomeCampo] ?? '') === '') {
            flash('Preencha todos os campos obrigatórios.', $voltar);
        }
    }

    $cpf = soNum($p['cpf']);
    $cns = soNum($p['cns']);
    $cargo = (int)$p['cargo_id'];
    $celularNumeros = strlen(soNum($p['celular']));
    $senhaDigitada = substr($_POST['senha'] ?? '', 0, 32);

    $status = 'Ativo';
    if (in_array($p['status'] ?? '', ['Ativo', 'Inativo'])) {
        $status = $p['status'];
    }

    if (!isset($cargos[$cargo])) {
        flash('Cargo inválido.', $voltar);
    }
    if (strlen($cns) != 15) {
        flash('O CNS deve ter 15 dígitos.', $voltar);
    }

    if ((!$antigo || $antigo['cpf'] !== $cpf) && !validarCpf($cpf)) {
        flash('CPF inválido. Confira os 11 dígitos.', $voltar);
    }
    if (!filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
        flash('E-mail inválido.', $voltar);
    }
    if ($celularNumeros < 10 || $celularNumeros > 11) {
        flash('Celular inválido. Use DDD + número.', $voltar);
    }
    if ($p['data_nascimento'] > date('Y-m-d')) {
        flash('A data de nascimento não pode estar no futuro.', $voltar);
    }
    if (!$id && strlen($senhaDigitada) < 6) {
        flash('A senha deve ter de 6 a 32 caracteres.', $voltar);
    }
    if ($id && $senhaDigitada !== '' && strlen($senhaDigitada) < 6) {
        flash('A nova senha deve ter de 6 a 32 caracteres.', $voltar);
    }

    $orgaoExigido = ORGAO_DO_CARGO[$cargo] ?? 'Nenhum';

    if ($p['orgao'] !== $orgaoExigido) {
        flash("Para o cargo {$cargos[$cargo]}, o órgão emissor deve ser $orgaoExigido.", $voltar);
    }

    $numeroConselho = $p['numero_conselho'] ?? '';
    $ufConselho = $p['estado_id'] ?? '';

    if ($orgaoExigido !== 'Nenhum' && ($numeroConselho === '' || $numeroConselho === '0' || $ufConselho === '')) {
        flash("Informe o número do $orgaoExigido e a UF do conselho.", $voltar);
    }
    if ($orgaoExigido === 'Nenhum' && $numeroConselho === '') {
        $numeroConselho = '0';
    }

    if ($id) {

        if ($id === $meuId) {
            $cargo = (int)$antigo['cargo_id'];
            $status = 'Ativo';
        }

        $perdeAdmin = (int)$antigo['cargo_id'] === 1 && ($cargo !== 1 || $status !== 'Ativo');

        if ($perdeAdmin) {
            $outroAdmin = lista("SELECT id FROM funcionarios WHERE cargo_id=1 AND status='Ativo' AND id<>?", [$id]);
            if (!$outroAdmin) {
                flash('O sistema precisa de pelo menos um administrador ativo.', $voltar);
            }
        }
    }

    $dados = [
        $p['nome'], $p['sobrenome'], $p['data_nascimento'], $p['genero'], $cpf, $cargo,
        $p['orgao'], $ufConselho ?: null, $numeroConselho, $cns, $p['celular'], $p['email'],
        $status, $p['data_cadastro']
    ];

    try {
        if ($id) {
            $pdo->prepare("UPDATE funcionarios SET nome=?, sobrenome=?, data_nascimento=?, genero=?, cpf=?, cargo_id=?, orgao=?, estado_id=?, numero_conselho=?, cns=?, celular=?, email=?, status=?, data_cadastro=? WHERE id=?")
                ->execute([...$dados, $id]);

            if ($senhaDigitada !== '') {
                $pdo->prepare("UPDATE funcionarios SET senha=? WHERE id=?")
                    ->execute([password_hash($senhaDigitada, PASSWORD_DEFAULT), $id]);
            }
        } else {
            $pdo->prepare("INSERT INTO funcionarios (nome, sobrenome, data_nascimento, genero, cpf, cargo_id, orgao, estado_id, numero_conselho, cns, celular, email, status, data_cadastro, senha) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([...$dados, password_hash($senhaDigitada, PASSWORD_DEFAULT)]);
        }
        flash('Funcionário salvo com sucesso!', 'funcionarios.php');
    } catch (PDOException $erro) {

        if (($erro->errorInfo[1] ?? 0) == 1062) {
            flash('Erro ao salvar: CPF ou e-mail já cadastrado.', $voltar);
        }
        flash('Erro ao salvar o funcionário.', $voltar);
    }
}

$editando = null;
if (isset($_GET['editar'])) {
    $editando = lista("SELECT * FROM funcionarios WHERE id=?", [(int)$_GET['editar']])[0] ?? null;
}

function valorFunc($func, $chave, $padrao = '') {
    return $func[$chave] ?? $padrao;
}

head('Funcionários', 'Cadastre e gerencie o quadro de colaboradores. Campos com <span class="obrig">*</span> são obrigatórios.');

$generos = ['Feminino', 'Masculino', 'Outro', 'Prefiro não informar'];
$listaGeneros = array_combine($generos, $generos);

$orgaos = ['Nenhum', 'CRM', 'COREN'];
$listaOrgaos = array_combine($orgaos, $orgaos);

$listaStatus = ['Ativo' => 'Ativo', 'Inativo' => 'Inativo'];

$tituloForm = $editando ? 'Editar Funcionário #' . $editando['id'] : 'Novo Funcionário';

echo '<h2 class="titulo-sec">' . $tituloForm . '</h2>';
echo '<form method="post" class="secoes" autocomplete="off">';
echo csrf();
echo '<input type="hidden" name="id" value="' . (int)valorFunc($editando, 'id', 0) . '">';

echo '<fieldset id="identificacao"><legend>Dados pessoais</legend>';
echo campo('Nome', 'nome', valorFunc($editando, 'nome'), 'required maxlength="50"');
echo campo('Sobrenome', 'sobrenome', valorFunc($editando, 'sobrenome'), 'required maxlength="50"');
echo campo('Data de nascimento', 'data_nascimento', valorFunc($editando, 'data_nascimento'), 'required max="' . date('Y-m-d') . '"', false, 'date');
echo selecao('Gênero', 'genero', $listaGeneros, valorFunc($editando, 'genero'));
echo campo('CPF (só números)', 'cpf', valorFunc($editando, 'cpf'), 'required maxlength="14" inputmode="numeric"', true);
echo '</fieldset>';

echo '<fieldset><legend>Função e documentos</legend>';
echo selecao('Cargo', 'cargo_id', $cargos, valorFunc($editando, 'cargo_id'));
echo selecao('Órgão emissor', 'orgao', $listaOrgaos, valorFunc($editando, 'orgao'));
echo selecao('UF do conselho', 'estado_id', $ufs, valorFunc($editando, 'estado_id'), false);
echo campo('Nº do conselho', 'numero_conselho', valorFunc($editando, 'numero_conselho'), 'required maxlength="20" placeholder="0 se o cargo não exige"');
echo campo('CNS (15 números)', 'cns', valorFunc($editando, 'cns'), 'required maxlength="15" inputmode="numeric"', true);
echo '</fieldset>';

if ($editando) {
    $rotuloSenha = 'Nova senha (vazio = manter)';
    $requiredSenha = '';
} else {
    $rotuloSenha = 'Senha (6 a 32 caracteres)';
    $requiredSenha = 'required ';
}

echo '<fieldset><legend>Contato e acesso ao sistema</legend>';
echo campo('Celular', 'celular', valorFunc($editando, 'celular'), 'required type="tel" placeholder="(88) 90000-0000"');
echo campo('E-mail', 'email', valorFunc($editando, 'email'), 'required maxlength="100"', false, 'email');
echo campo($rotuloSenha, 'senha', '', $requiredSenha . 'minlength="6" maxlength="32" autocomplete="new-password"', false, 'password');
echo selecao('Status', 'status', $listaStatus, valorFunc($editando, 'status', 'Ativo'));
echo campo('Data de cadastro', 'data_cadastro', valorFunc($editando, 'data_cadastro', date('Y-m-d')), 'required', false, 'date');
echo '</fieldset>';

echo '<div class="acoes">';
echo '<button type="submit" class="btn btn-primario">' . ($editando ? 'Atualizar' : 'Cadastrar') . '</button>';
if ($editando) {
    echo '<a class="btn btn-secundario" style="text-decoration:none" href="funcionarios.php">Cancelar edição</a>';
}
echo '</div>';
echo '</form>';

echo '<script>';
echo 'const ORG = {3: "COREN", 4: "CRM"};';
echo 'document.getElementById("cargo_id").addEventListener("change", function () {';
echo '  document.getElementById("orgao").value = ORG[this.value] || "Nenhum";';
echo '});';
echo '</script>';

$busca = trim($_GET['q'] ?? '');
$filtroCargo = (int)($_GET['cargo'] ?? 0);
$filtroStatus = $_GET['status'] ?? '';

$condicoes = [];
$parametros = [];

if ($busca !== '') {
    $condicoes[] = "(CONCAT(f.nome,' ',f.sobrenome) LIKE ? OR f.email LIKE ? OR f.cpf = ?)";
    array_push($parametros, "%$busca%", "%$busca%", soNum($busca) ?: 'x');
}
if ($filtroCargo) {
    $condicoes[] = 'f.cargo_id = ?';
    $parametros[] = $filtroCargo;
}
if (in_array($filtroStatus, ['Ativo', 'Inativo'])) {
    $condicoes[] = 'f.status = ?';
    $parametros[] = $filtroStatus;
}

echo '<h2 class="titulo-sec">Funcionários cadastrados</h2>';

echo '<form class="busca" method="get">';
echo campo('Buscar', 'q', $busca, 'placeholder="Nome, e-mail ou CPF"');
echo filtro('Cargo', 'cargo', $cargos, $filtroCargo ?: '');
echo filtro('Status', 'status', $listaStatus, $filtroStatus);
echo '<button class="btn btn-primario" style="align-self:end">Buscar</button>';

if ($busca !== '' || $filtroCargo || $filtroStatus) {
    echo '<a class="btn btn-secundario" style="align-self:end;text-decoration:none" href="funcionarios.php">Limpar</a>';
}
echo '</form>';

$sql = "SELECT f.*, c.nome cargo FROM funcionarios f JOIN cargo c ON c.id = f.cargo_id";
if ($condicoes) {
    $sql .= ' WHERE ' . implode(' AND ', $condicoes);
}
$sql .= " ORDER BY f.nome, f.sobrenome LIMIT 100";

$linhas = [];

foreach (lista($sql, $parametros) as $func) {

    $bloqueado = $func['bloqueado_ate'] && strtotime($func['bloqueado_ate']) > time();

    if ($func['ultimo_acesso']) {
        $ultimoAcesso = date('d/m/Y H:i', strtotime($func['ultimo_acesso']));
    } else {
        $ultimoAcesso = '—';
    }

    $classeStatus = ($func['status'] == 'Ativo') ? '' : 'off';
    $etiquetas = '<span class="tag ' . $classeStatus . '">' . $func['status'] . '</span>';
    if ($bloqueado) {
        $etiquetas .= ' <span class="tag r3">Bloqueado</span>';
    }

    $acoes = '<a href="?editar=' . $func['id'] . '">Editar</a> ';

    if ($func['id'] != $meuId) {
        $textoBotao = ($func['status'] == 'Ativo') ? 'Inativar' : 'Ativar';
        $acoes .= btnPost('status', $func['id'], $textoBotao, 'Alterar o status deste funcionário?');
    }
    if ($bloqueado) {
        $acoes .= ' ' . btnPost('desbloquear', $func['id'], 'Desbloquear');
    }

    $linhas[] = [
        (int)$func['id'],
        e($func['nome'] . ' ' . $func['sobrenome']),
        e($func['cargo']),
        e($func['email']),
        $ultimoAcesso,
        $etiquetas,
        $acoes
    ];
}

echo tabela(['ID', 'Nome', 'Cargo', 'E-mail', 'Último acesso', 'Status', 'Ações'], $linhas);

foot();
