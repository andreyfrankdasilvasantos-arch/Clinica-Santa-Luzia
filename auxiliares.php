<?php

require_once 'inc.php';
auth([1]);

$tabelas = [
    'cargo' => 'Cargos',
    'risco' => 'Riscos',
    'ecivil' => 'Estado civil',
    'estados' => 'Estados (UF)',
    'cidades' => 'Cidades'
];

$rotulos = [
    'cargo' => 'Nome do cargo',
    'risco' => 'Descrição do risco (classificação clínica)',
    'ecivil' => 'Descrição do estado civil',
    'estados' => 'Nome do estado',
    'cidades' => 'Nome da cidade'
];

$t = $_GET['t'] ?? '';
if (!isset($tabelas[$t])) {
    $t = 'cargo';
}
$url = "auxiliares.php?t=$t";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    $estadoId = (int)($_POST['estado_id'] ?? 0);

    try {

if (($_POST['acao'] ?? '') === 'excluir') { $pdo->prepare("DELETE FROM $t WHERE id=?")->execute([$id]);
    flash('Registro excluído.', $url);}

if ($nome === '' || ($t == 'cidades' && !$estadoId)) {
            flash('Preencha os campos obrigatórios.', $url);
}

if ($t == 'cidades') {
if ($id) {
    $pdo->prepare("UPDATE cidades SET nome=?, estado_id=? WHERE id=?")->execute([$nome, $estadoId, $id]);
} else {
    $pdo->prepare("INSERT INTO cidades (nome, estado_id) VALUES (?,?)")->execute([$nome, $estadoId]);
}
    } else {
if ($id) {
    $pdo->prepare("UPDATE $t SET nome=? WHERE id=?")->execute([$nome, $id]);
} else {
    $pdo->prepare("INSERT INTO $t (nome) VALUES (?)")->execute([$nome]);
}
    }

    flash('Salvo com sucesso!', $url);
    } catch (PDOException $erro) {
    flash('Não foi possível concluir: registro duplicado ou em uso por outros cadastros.', $url);
    }
}

$editando = null;
if (isset($_GET['editar'])) {
    $editando = lista("SELECT * FROM $t WHERE id=?", [(int)$_GET['editar']])[0] ?? null;
}

head('Cargos e tabelas auxiliares', 'Tabelas-pai usadas nos demais cadastros. Cadastre-as antes de usar o restante do sistema.');

echo '<div class="abas">';
foreach ($tabelas as $chave => $nomeTabela) {
    $classe = ($chave == $t) ? ' class="on"' : '';
    echo '<a href="?t=' . $chave . '"' . $classe . '>' . $nomeTabela . '</a>';
}
echo '</div>';

$tituloForm = ($editando ? 'Editar' : 'Novo') . ' — ' . $tabelas[$t];

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>' . $tituloForm . '</legend>';
echo csrf();
echo '<input type="hidden" name="id" value="' . (int)($editando['id'] ?? 0) . '">';

echo campo($rotulos[$t], 'nome', $editando['nome'] ?? '', 'required maxlength="100"', $t != 'cidades');

if ($t == 'cidades') {
    $listaEstados = mapa("SELECT id, nome FROM estados ORDER BY nome");
    echo selecao('Estado', 'estado_id', $listaEstados, $editando['estado_id'] ?? '');
}

echo botoes();
echo '</fieldset>';
echo '</form>';

$busca = trim($_GET['q'] ?? '');

echo '<h2 class="titulo-sec">Pesquisar</h2>';

echo '<form class="busca" method="get">';
echo '<input type="hidden" name="t" value="' . e($t) . '">';
echo campo($t == 'cidades' ? 'Cidade ou estado' : 'Nome', 'q', $busca, 'placeholder="Digite para pesquisar"');
echo '<button class="btn btn-primario" style="align-self:end">Buscar</button>';
echo '</form>';

if ($t == 'cidades') {
    $sql = "SELECT x.*, e.nome estado FROM cidades x JOIN estados e ON e.id = x.estado_id 
    WHERE (x.nome LIKE ? OR e.nome LIKE ?)
    ORDER BY x.nome LIMIT 200";
    $parametros = ["%$busca%", "%$busca%"];
} else {
    $sql = "SELECT x.* FROM $t x
            WHERE (x.nome LIKE ?)
            ORDER BY x.nome LIMIT 200";
    $parametros = ["%$busca%"];
}

$linhas = [];

foreach (lista($sql, $parametros) as $registro) {
    $linha = [$registro['id'], e($registro['nome'])];

if ($t == 'cidades') { 
    $linha[] = e($registro['estado']);
}

$linha[] = '<a href="?t=' . $t . '&editar=' . $registro['id'] . '">Editar</a> '
             . btnPost('excluir', $registro['id'], 'Excluir', 'Excluir este registro?');

$linhas[] = $linha;
}

$cabecalho = ['ID', 'Nome'];
if ($t == 'cidades') {
    $cabecalho[] = 'Estado';
}
$cabecalho[] = 'Ações';

echo tabela($cabecalho, $linhas);

foot();
