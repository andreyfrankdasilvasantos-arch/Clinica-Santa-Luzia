<?php

require_once 'inc.php';
auth([2]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') { $id = (int)($_POST['id'] ?? 0);

if (($_POST['acao'] ?? '') === 'cancelar') {
    $pdo->prepare("UPDATE atendimentos SET status='cancelado' WHERE id=? AND status IN ('aguardando_triagem','aguardando_consulta')")->execute([$id]);
    flash('Atendimento cancelado.', 'atendimentos.php');
}

$emAndamento = lista("SELECT id FROM atendimentos WHERE paciente_id=? AND status NOT IN ('finalizado','cancelado')", [$id]);

if ($emAndamento) {
    flash('Este paciente já possui atendimento em andamento.', 'atendimentos.php');
}

    $pdo->prepare("INSERT INTO atendimentos (paciente_id, recepcionista_id) VALUES (?,?)")
        ->execute([$id, $_SESSION['u']['id']]);

    flash('Atendimento aberto. O paciente entrou na fila e aguarda a triagem.', 'atendimentos.php');
}

$busca = trim($_GET['q'] ?? '');

head('Abertura de atendimento', 'Busque o paciente no banco de dados e confirme a solicitação de atendimento.');

echo '<form class="busca" method="get">';
echo campo('Buscar paciente (nome, CPF ou CNS)', 'q', $busca, 'required');
echo '<button class="btn btn-primario" style="align-self:end">Buscar</button>';
echo '</form>';

if ($busca !== '') {
    $linhas = [];
    $numeros = soNum($busca) ?: 'x';
    $pacientes = lista("SELECT * FROM pacientes WHERE nome LIKE ? OR cpf = ? OR cns = ? ORDER BY nome LIMIT 20", ["%$busca%", $numeros, $numeros]);

    foreach ($pacientes as $paciente) {
    $linhas[] = [
    e($paciente['nome']),
    e($paciente['cpf']),
    dt($paciente['data_nascimento']),
    btnPost('abrir', $paciente['id'], 'Abrir atendimento', 'Confirmar abertura de atendimento?')
];
    }

    echo tabela(['Nome', 'CPF', 'Nascimento', 'Ação'], $linhas);
}

echo '<h2 class="titulo-sec">Fila de hoje</h2>';

$nomesStatus = [
    'aguardando_triagem' => 'Aguardando triagem',
    'aguardando_consulta' => 'Aguardando consulta',
    'finalizado' => 'Finalizado',
    'cancelado' => 'Cancelado'
];

$fila = lista("SELECT a.*, p.nome, t.risco_id, r.nome risco
    FROM atendimentos a
    JOIN pacientes p ON p.id = a.paciente_id
    LEFT JOIN triagens t ON t.atendimento_id = a.id
    LEFT JOIN risco r ON r.id = t.risco_id
    WHERE DATE(a.data_abertura) = CURDATE()
    ORDER BY a.data_abertura");

$linhas = [];

foreach ($fila as $item) {

$classeStatus = ($item['status'] == 'cancelado') ? ' off' : '';
$status = '<span class="tag' . $classeStatus . '">' . $nomesStatus[$item['status']] . '</span>';

if ($item['risco']) {
        $risco = '<span class="tag r' . $item['risco_id'] . '">' . e($item['risco']) . '</span>';
} else {
        $risco = '—';
}

$botaoCancelar = '';
    if (in_array($item['status'], ['aguardando_triagem', 'aguardando_consulta'])) {
        $botaoCancelar = btnPost('cancelar', $item['id'], 'Cancelar', 'Cancelar este atendimento? O paciente sai da fila.');
    }

$linhas[] = [
    $item['id'],
    e($item['nome']),
    date('H:i', strtotime($item['data_abertura'])),
    $status,
    $risco,
    $botaoCancelar
];
}

echo tabela(['Nº', 'Paciente', 'Chegada', 'Status', 'Risco', 'Ação'], $linhas);

foot();
