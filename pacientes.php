<?php

require_once 'inc.php';
auth([2]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $p = array_map('trim', $_POST);

    $cpf = soNum($p['cpf'] ?? '');
    $cns = soNum($p['cns'] ?? '');

    $voltar = 'pacientes.php' . ($id ? "?editar=$id" : '');

    $obrigatorios = ['nome', 'cns', 'data_nascimento', 'genero', 'cpf', 'endereco',
                     'ecivil_id', 'telefone', 'email', 'cidade_id', 'nome_da_mae'];

    foreach ($obrigatorios as $nomeCampo) {
        if (($p[$nomeCampo] ?? '') === '') {
            flash('Preencha todos os campos obrigatórios.', $voltar);
        }
    }

    if (strlen($cpf) != 11 || strlen($cns) != 15) {
        flash('CPF deve ter 11 dígitos e CNS 15 dígitos.', $voltar);
    }

    $escolaridade = ($p['escolaridade'] ?? '') ?: null;
    $responsavel = ($p['nome_do_responsavel'] ?? '') ?: null;

    $dados = [
        $p['nome'], $cns, $p['data_nascimento'], $p['genero'], $cpf, $p['endereco'],
        (int)$p['ecivil_id'], $p['telefone'], $p['email'], (int)$p['cidade_id'],
        $p['nome_da_mae'], $escolaridade, $responsavel
    ];

    try {
        if ($id) {

            $pdo->prepare("UPDATE pacientes SET nome=?, cns=?, data_nascimento=?, genero=?, cpf=?, endereco=?, ecivil_id=?, telefone=?, email=?, cidade_id=?, nome_da_mae=?, escolaridade=?, nome_do_responsavel=? WHERE id=?")
                ->execute([...$dados, $id]);
        } else {

            $pdo->prepare("INSERT INTO pacientes (nome, cns, data_nascimento, genero, cpf, endereco, ecivil_id, telefone, email, cidade_id, nome_da_mae, escolaridade, nome_do_responsavel) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute($dados);
        }
        flash('Paciente salvo com sucesso!', 'pacientes.php');
    } catch (PDOException $erro) {
        flash('Erro ao salvar: CPF ou CNS já cadastrado.', $voltar);
    }
}

$editando = null;
if (isset($_GET['editar'])) {
    $editando = lista("SELECT * FROM pacientes WHERE id=?", [(int)$_GET['editar']])[0] ?? null;
}

function valorPaciente($paciente, $chave) {
    return $paciente[$chave] ?? '';
}

$busca = trim($_GET['q'] ?? '');

head('Cadastro de pacientes', 'Preencha os dados do paciente. Campos com <span class="obrig">*</span> são obrigatórios.');

$cidades = mapa("SELECT c.id, CONCAT(c.nome,' - ',e.nome) FROM cidades c JOIN estados e ON e.id = c.estado_id ORDER BY c.nome");

$generos = ['Feminino', 'Masculino', 'Outro', 'Prefiro não informar'];
$listaGeneros = array_combine($generos, $generos);

$niveis = ['Fundamental incompleto', 'Fundamental completo', 'Médio incompleto', 'Médio completo',
           'Superior incompleto', 'Superior completo', 'Pós-graduação'];
$listaEscolaridade = array_combine($niveis, $niveis);

$tituloForm = $editando ? 'Editar paciente #' . $editando['id'] : 'Novo paciente';
$idEscondido = (int)($editando['id'] ?? 0);

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>' . $tituloForm . '</legend>';
echo csrf();
echo '<input type="hidden" name="id" value="' . $idEscondido . '">';

echo campo('Nome completo', 'nome', valorPaciente($editando, 'nome'), 'required maxlength="100"', true);
echo campo('Data de nascimento', 'data_nascimento', valorPaciente($editando, 'data_nascimento'), 'required', false, 'date');
echo selecao('Gênero', 'genero', $listaGeneros, valorPaciente($editando, 'genero'));
echo campo('CPF', 'cpf', valorPaciente($editando, 'cpf'), 'required maxlength="14" inputmode="numeric" placeholder="000.000.000-00"');
echo campo('Cartão Nacional de Saúde (CNS)', 'cns', valorPaciente($editando, 'cns'), 'required maxlength="15" inputmode="numeric"');
echo selecao('Estado civil', 'ecivil_id', mapa("SELECT id, nome FROM ecivil ORDER BY id"), valorPaciente($editando, 'ecivil_id'));
echo selecao('Naturalidade', 'cidade_id', $cidades, valorPaciente($editando, 'cidade_id'));
echo campo('Telefone', 'telefone', valorPaciente($editando, 'telefone'), 'required type="tel" placeholder="(88) 90000-0000"');
echo campo('E-mail', 'email', valorPaciente($editando, 'email'), 'required maxlength="100"', false, 'email');
echo campo('Endereço', 'endereco', valorPaciente($editando, 'endereco'), 'required maxlength="150" placeholder="Rua, número, bairro"', true);
echo campo('Nome da mãe', 'nome_da_mae', valorPaciente($editando, 'nome_da_mae'), 'required maxlength="100"', true);
echo selecao('Escolaridade', 'escolaridade', $listaEscolaridade, valorPaciente($editando, 'escolaridade'), false);
echo campo('Nome do responsável', 'nome_do_responsavel', valorPaciente($editando, 'nome_do_responsavel'), 'maxlength="100" placeholder="Apenas para menores de idade"');
echo botoes('Salvar paciente');

echo '</fieldset>';
echo '</form>';

echo '<h2 class="titulo-sec">Pesquisar pacientes</h2>';

echo '<form class="busca" method="get">';
echo campo('Nome, CPF ou CNS', 'q', $busca, 'placeholder="Digite para pesquisar"');
echo '<button class="btn btn-primario" style="align-self:end">Buscar</button>';
echo '</form>';

$numeros = soNum($busca) ?: 'x';

$pacientes = lista("SELECT * FROM pacientes
                    WHERE nome LIKE ? OR cpf = ? OR cns = ?
                    ORDER BY nome
                    LIMIT 50", ["%$busca%", $numeros, $numeros]);

$linhas = [];
foreach ($pacientes as $paciente) {
    $linhas[] = [
        e($paciente['nome']),
        e($paciente['cpf']),
        e($paciente['cns']),
        dt($paciente['data_nascimento']),
        '<a href="?editar=' . $paciente['id'] . '">Editar</a>'
    ];
}

echo tabela(['Nome', 'CPF', 'CNS', 'Nascimento', 'Ações'], $linhas);

foot();
