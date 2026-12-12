<?php

require_once 'inc.php';
auth([4]);

$idAtend = (int)($_GET['a'] ?? 0);

$atendimento = null;
if ($idAtend) {
    $atendimento = lista("SELECT a.*, p.nome, p.cpf, p.data_nascimento, t.*, r.nome risco
                          FROM atendimentos a
                          JOIN pacientes p ON p.id = a.paciente_id
                          JOIN triagens t ON t.atendimento_id = a.id
                          JOIN risco r ON r.id = t.risco_id
                          WHERE a.id = ? AND a.status = 'aguardando_consulta'", [$idAtend])[0] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $atendimento) {
    $p = array_map('trim', $_POST);

    $obrigatorios = ['queixa', 'anamnese', 'cid', 'diagnostico', 'relato', 'medicamento', 'data_atendimento', 'horario_final'];

    foreach ($obrigatorios as $nomeCampo) {
        if (($p[$nomeCampo] ?? '') === '') {
            flash('Preencha todos os campos obrigatórios.', "consulta.php?a=$idAtend");
        }
    }

    $pdo->prepare("INSERT INTO consultas (atendimento_id, medico_id, queixa, anamnese, cid, diagnostico, relato, medicamento, data_atendimento, horario_final) VALUES (?,?,?,?,?,?,?,?,?,?)")
        ->execute([
            $idAtend,
            $_SESSION['u']['id'],
            $p['queixa'],
            $p['anamnese'],
            strtoupper($p['cid']),
            $p['diagnostico'],
            $p['relato'],
            $p['medicamento'],
            $p['data_atendimento'],
            $p['horario_final']
        ]);

    $pdo->prepare("UPDATE atendimentos SET status='finalizado' WHERE id=?")
        ->execute([$idAtend]);

    flash('Consulta finalizada. Documento gerado.', "documento.php?a=$idAtend");
}

if (!$atendimento) {
    head('Consultas', 'Pacientes triados, com os casos mais graves primeiro.');

    $linhas = [];
    $fila = lista("SELECT a.id, a.data_abertura, p.nome, t.risco_id, r.nome risco
                   FROM atendimentos a
                   JOIN pacientes p ON p.id = a.paciente_id
                   JOIN triagens t ON t.atendimento_id = a.id
                   JOIN risco r ON r.id = t.risco_id
                   WHERE a.status = 'aguardando_consulta'
                   ORDER BY t.risco_id DESC, a.data_abertura");

    foreach ($fila as $item) {
        $linhas[] = [
            $item['id'],
            e($item['nome']),
            '<span class="tag r' . $item['risco_id'] . '">' . e($item['risco']) . '</span>',
            '<a href="?a=' . $item['id'] . '">Atender</a>'
        ];
    }
    echo tabela(['Nº', 'Paciente', 'Risco', 'Ação'], $linhas);

    echo '<h2 class="titulo-sec">Minhas consultas recentes</h2>';

    $linhas = [];
    $recentes = lista("SELECT a.id, c.data_atendimento, c.cid, c.diagnostico, p.nome
                       FROM consultas c
                       JOIN atendimentos a ON a.id = c.atendimento_id
                       JOIN pacientes p ON p.id = a.paciente_id
                       WHERE c.medico_id = ?
                       ORDER BY c.id DESC
                       LIMIT 15", [$_SESSION['u']['id']]);

    foreach ($recentes as $item) {
        $linhas[] = [
            dt($item['data_atendimento']),
            e($item['nome']),
            e($item['cid'] . ' — ' . $item['diagnostico']),
            '<a target="_blank" href="documento.php?a=' . $item['id'] . '">Abrir documento</a>'
        ];
    }
    echo tabela(['Data', 'Paciente', 'Diagnóstico', 'Documento'], $linhas);

    foot();
    exit;
}

head('Consulta médica', 'Veja os dados da triagem, registre o diagnóstico e emita o documento.');

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>Paciente: ' . e($atendimento['nome']) . '</legend>';
echo csrf();

echo '<div class="resumo">';
echo '<div><b>Risco:</b> <span class="tag r' . $atendimento['risco_id'] . '">' . e($atendimento['risco']) . '</span></div>';
echo '<div><b>Nascimento:</b> ' . dt($atendimento['data_nascimento']) . '</div>';
echo '<div><b>Temp.:</b> ' . $atendimento['temperatura'] . ' °C &nbsp; <b>PA:</b> ' . e($atendimento['pressao']) . '</div>';
echo '<div><b>FC/FR:</b> ' . $atendimento['freq_cardiaca'] . ' / ' . $atendimento['freq_respiratoria'] . ' &nbsp; <b>Glicemia:</b> ' . $atendimento['glicemia'] . '</div>';
echo '<div><b>Peso/Altura:</b> ' . $atendimento['peso'] . ' kg / ' . $atendimento['altura'] . ' m &nbsp; <b>IMC:</b> ' . $atendimento['imc'] . '</div>';
echo '<div><b>Alergias:</b> ' . e($atendimento['alergias']) . '</div>';
echo '<div><b>Comorbidades:</b> ' . e($atendimento['comorbidades']) . '</div>';
echo '<div><b>Obs.:</b> ' . e($atendimento['observacoes']) . '</div>';
echo '<div class="span-2"><a class="link" target="_blank" href="historico.php?cpf=' . e($atendimento['cpf']) . '">Ver histórico do paciente ↗</a></div>';
echo '</div>';

echo campo('Queixa principal', 'queixa', '', 'required maxlength="255"', true);

echo '<div class="campo span-2">';
echo '<label>Relato de anamnese <span class="obrig">*</span></label>';
echo '<textarea name="anamnese" required></textarea>';
echo '</div>';

echo campo('CID', 'cid', '', 'required maxlength="10" placeholder="Ex: J11"');
echo campo('Diagnóstico', 'diagnostico', '', 'required maxlength="255"');

echo '<div class="campo span-2">';
echo '<label>Relato do diagnóstico <span class="obrig">*</span></label>';
echo '<textarea name="relato" required></textarea>';
echo '</div>';

echo campo('Medicamento para tratamento', 'medicamento', '', 'required maxlength="255"', true);
echo campo('Data do atendimento', 'data_atendimento', date('Y-m-d'), 'required', false, 'date');
echo campo('Horário final do atendimento', 'horario_final', date('H:i'), 'required', false, 'time');
echo botoes('Finalizar e emitir documento');

echo '</fieldset>';
echo '</form>';

foot();
