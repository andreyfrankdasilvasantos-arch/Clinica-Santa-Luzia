<?php

require_once 'inc.php';
auth([1]);

function dataValida($texto) {
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
        return $texto;
    }
    return null;
}

$de = dataValida($_GET['de'] ?? '') ?? date('Y-m-01');
$ate = dataValida($_GET['ate'] ?? '') ?? date('Y-m-d');
$filtroStatus = $_GET['status'] ?? '';
$filtroRisco = (int)($_GET['risco'] ?? 0);

$nomesStatus = [
    'aguardando_triagem' => 'Aguardando triagem',
    'aguardando_consulta' => 'Aguardando consulta',
    'finalizado' => 'Finalizado',
    'cancelado' => 'Cancelado'
];

$condicoes = ['DATE(a.data_abertura) BETWEEN ? AND ?'];
$parametros = [$de, $ate];

if (isset($nomesStatus[$filtroStatus])) {
    $condicoes[] = 'a.status = ?';
    $parametros[] = $filtroStatus;
}

if ($filtroRisco) {
    $condicoes[] = 't.risco_id = ?';
    $parametros[] = $filtroRisco;
}

$dados = lista("SELECT a.id, a.data_abertura, a.status, p.nome paciente, t.risco_id, r.nome risco,
                       CONCAT(m.nome,' ',m.sobrenome) medico,
                       CONCAT(rc.nome,' ',rc.sobrenome) recepcionista
                FROM atendimentos a
                JOIN pacientes p ON p.id = a.paciente_id
                JOIN funcionarios rc ON rc.id = a.recepcionista_id
                LEFT JOIN triagens t ON t.atendimento_id = a.id
                LEFT JOIN risco r ON r.id = t.risco_id
                LEFT JOIN consultas c ON c.atendimento_id = a.id
                LEFT JOIN funcionarios m ON m.id = c.medico_id
                WHERE " . implode(' AND ', $condicoes) . "
                ORDER BY a.data_abertura DESC
                LIMIT 500", $parametros);

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="atendimentos_' . $de . '_a_' . $ate . '.csv"');

    $saida = fopen('php://output', 'w');

    fwrite($saida, "\xEF\xBB\xBF");

    fputcsv($saida, ['Nº', 'Data/hora', 'Paciente', 'Status', 'Risco', 'Médico', 'Recepcionista'], ';');

    foreach ($dados as $linha) {
        fputcsv($saida, [
            $linha['id'],
            date('d/m/Y H:i', strtotime($linha['data_abertura'])),
            $linha['paciente'],
            $nomesStatus[$linha['status']],
            $linha['risco'],
            $linha['medico'],
            $linha['recepcionista']
        ], ';');
    }
    exit;
}

function contarSe($dados, $funcao) {
    return count(array_filter($dados, $funcao));
}

head('Relatório de atendimentos', 'Visão geral do período. Mostra apenas dados operacionais (sem diagnósticos).');

echo '<form class="busca" method="get">';
echo campo('De', 'de', $de, '', false, 'date');
echo campo('Até', 'ate', $ate, '', false, 'date');
echo filtro('Status', 'status', $nomesStatus, $filtroStatus);
echo filtro('Risco', 'risco', mapa("SELECT id, nome FROM risco ORDER BY id"), $filtroRisco ?: '');
echo '<button class="btn btn-primario" style="align-self:end">Filtrar</button>';
echo '</form>';

$totais = [
    ['Atendimentos', count($dados)],
    ['Finalizados', contarSe($dados, fn($r) => $r['status'] == 'finalizado')],
    ['Em andamento', contarSe($dados, fn($r) => str_starts_with($r['status'], 'aguardando'))],
    ['Cancelados', contarSe($dados, fn($r) => $r['status'] == 'cancelado')],
    ['Emergências', contarSe($dados, fn($r) => $r['risco_id'] == 3)]
];

echo '<div class="cartoes">';
foreach ($totais as [$titulo, $numero]) {
    echo '<div class="cartao"><strong>' . $numero . '</strong>' . $titulo . '</div>';
}
echo '</div>';

$linkCsv = '?' . e(http_build_query(array_merge($_GET, ['csv' => 1])));
echo '<p><a class="link" href="' . $linkCsv . '">Baixar CSV (Excel) ↓</a>';
if (count($dados) == 500) {
    echo ' — exibindo os 500 mais recentes';
}
echo '</p>';

$linhas = [];
foreach ($dados as $item) {

    $classeStatus = ($item['status'] == 'cancelado') ? ' off' : '';
    $status = '<span class="tag' . $classeStatus . '">' . $nomesStatus[$item['status']] . '</span>';

    if ($item['risco']) {
        $risco = '<span class="tag r' . $item['risco_id'] . '">' . e($item['risco']) . '</span>';
    } else {
        $risco = '—';
    }

    $linhas[] = [
        $item['id'],
        date('d/m/Y H:i', strtotime($item['data_abertura'])),
        e($item['paciente']),
        $status,
        $risco,
        e($item['medico'] ?? '—'),
        e($item['recepcionista'])
    ];
}

echo tabela(['Nº', 'Abertura', 'Paciente', 'Status', 'Risco', 'Médico', 'Recepcionista'], $linhas);

foot();
