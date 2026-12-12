<?php

require_once 'inc.php';
auth([3, 4]);

$busca = trim($_GET['q'] ?? $_GET['cpf'] ?? '');
$pacienteId = (int)($_GET['p'] ?? 0);

head('Histórico do paciente', 'Pesquise pelo CPF ou nome para ver todos os atendimentos anteriores.');

echo '<form class="busca" method="get">';
echo campo('CPF ou nome do paciente', 'q', $busca, 'required');
echo '<button class="btn btn-primario" style="align-self:end">Pesquisar</button>';
echo '</form>';

if ($busca !== '') {
    $linhas = [];

    $cpfBusca = soNum($busca) ?: 'x';

    $pacientes = lista("SELECT id, nome, cpf, data_nascimento
                        FROM pacientes
                        WHERE nome LIKE ? OR cpf = ?
                        ORDER BY nome
                        LIMIT 30", ["%$busca%", $cpfBusca]);

    foreach ($pacientes as $paciente) {
        $link = '<a href="?q=' . urlencode($busca) . '&p=' . $paciente['id'] . '">Ver histórico</a>';

        $linhas[] = [
            e($paciente['nome']),
            e($paciente['cpf']),
            dt($paciente['data_nascimento']),
            $link
        ];
    }

    echo tabela(['Nome', 'CPF', 'Nascimento', 'Ação'], $linhas);
}

if ($pacienteId) {
    $linhas = [];

    $nomePaciente = lista("SELECT nome FROM pacientes WHERE id=?", [$pacienteId])[0]['nome'] ?? '';

    echo '<h2 class="titulo-sec">Atendimentos de ' . e($nomePaciente) . '</h2>';

    $atendimentos = lista("SELECT a.id, a.data_abertura, a.status, c.cid, c.diagnostico, r.nome risco, t.risco_id
                           FROM atendimentos a
                           LEFT JOIN consultas c ON c.atendimento_id = a.id
                           LEFT JOIN triagens t ON t.atendimento_id = a.id
                           LEFT JOIN risco r ON r.id = t.risco_id
                           WHERE a.paciente_id = ?
                           ORDER BY a.data_abertura DESC", [$pacienteId]);

    foreach ($atendimentos as $atend) {

        if ($atend['risco']) {
            $risco = '<span class="tag r' . $atend['risco_id'] . '">' . e($atend['risco']) . '</span>';
        } else {
            $risco = '-';
        }

        if ($atend['cid']) {
            $situacao = $atend['cid'] . ' — ' . $atend['diagnostico'];
        } else {
            $situacao = str_replace('_', ' ', $atend['status']);
        }

        $documento = '';
        if ($atend['status'] == 'finalizado') {
            $documento = '<a target="_blank" href="documento.php?a=' . $atend['id'] . '">Abrir documento</a>';
        }

        $linhas[] = [dt($atend['data_abertura']), $risco, e($situacao), $documento];
    }

    echo tabela(['Data', 'Risco', 'Diagnóstico / situação', 'Documento'], $linhas);
}

foot();
