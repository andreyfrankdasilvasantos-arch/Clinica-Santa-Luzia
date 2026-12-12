<?php

require_once 'inc.php';
auth([3]);

$idAtend = (int)($_GET['a'] ?? 0);
$editando = isset($_GET['editar']);
$meuId = (int)$_SESSION['u']['id'];

$atendimento = null;
if ($idAtend) {
    $statusEsperado = $editando ? 'aguardando_consulta' : 'aguardando_triagem';

    $atendimento = lista("SELECT a.*, p.nome, p.data_nascimento
                          FROM atendimentos a
                          JOIN pacientes p ON p.id = a.paciente_id
                          WHERE a.id = ? AND a.status = ?", [$idAtend, $statusEsperado])[0] ?? null;
}

$triagem = null;
if ($atendimento && $editando) {
    $triagem = lista("SELECT * FROM triagens WHERE atendimento_id = ?", [$idAtend])[0] ?? null;
}
if ($editando && !$triagem) {
    $atendimento = null;
}

$voltar = "triagem.php?a=$idAtend" . ($editando ? '&editar=1' : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $atendimento) {
    $p = array_map('trim', $_POST);

    $obrigatorios = ['temperatura', 'pressao', 'fc', 'fr', 'glicemia', 'peso', 'altura',
                     'alergias', 'comorbidades', 'observacoes', 'risco_id'];

    foreach ($obrigatorios as $nomeCampo) {
        if (($p[$nomeCampo] ?? '') === '') {
            flash('Preencha todos os campos obrigatórios.', $voltar);
        }
    }

    $temperatura = (float)str_replace(',', '.', $p['temperatura']);
    $peso = (float)str_replace(',', '.', $p['peso']);
    $altura = (float)str_replace(',', '.', $p['altura']);

    if ($altura > 3) {
        $altura = $altura / 100;
    }

    if ($altura <= 0 || $peso <= 0) {
        flash('Peso e altura devem ser maiores que zero.', $voltar);
    }

    $imc = round($peso / ($altura * $altura), 2);

    $dados = [
        $meuId, $temperatura, $p['pressao'], (int)$p['fc'], (int)$p['fr'], (int)$p['glicemia'],
        $peso, $altura, $imc, $p['alergias'], $p['comorbidades'], $p['observacoes'],
        (int)$p['risco_id'], $idAtend
    ];

    if ($triagem) {
        $pdo->prepare("UPDATE triagens SET enfermeiro_id=?, temperatura=?, pressao=?, freq_cardiaca=?, freq_respiratoria=?, glicemia=?, peso=?, altura=?, imc=?, alergias=?, comorbidades=?, observacoes=?, risco_id=? WHERE atendimento_id=?")
            ->execute($dados);
        flash("Triagem corrigida (IMC $imc).", 'triagem.php');
    }

    $pdo->prepare("INSERT INTO triagens (enfermeiro_id, temperatura, pressao, freq_cardiaca, freq_respiratoria, glicemia, peso, altura, imc, alergias, comorbidades, observacoes, risco_id, atendimento_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute($dados);

    $pdo->prepare("UPDATE atendimentos SET status='aguardando_consulta' WHERE id=?")
        ->execute([$idAtend]);

    flash("Triagem registrada (IMC $imc). Paciente encaminhado para a consulta médica.", 'triagem.php');
}

if (!$atendimento) {
    head('Triagem clínica', 'Pacientes aguardando atendimento, por ordem de chegada.');

    $linhas = [];
    $fila = lista("SELECT a.id, a.data_abertura, p.nome
                   FROM atendimentos a
                   JOIN pacientes p ON p.id = a.paciente_id
                   WHERE a.status = 'aguardando_triagem'
                   ORDER BY a.data_abertura");

    foreach ($fila as $item) {
        $linhas[] = [
            $item['id'],
            e($item['nome']),
            date('H:i', strtotime($item['data_abertura'])),
            '<a href="?a=' . $item['id'] . '">Iniciar triagem</a>'
        ];
    }
    echo tabela(['Nº', 'Paciente', 'Chegada', 'Ação'], $linhas);

    echo '<h2 class="titulo-sec">Minhas triagens recentes</h2>';

    $nomesStatus = [
        'aguardando_triagem' => 'Aguardando triagem',
        'aguardando_consulta' => 'Aguardando consulta',
        'finalizado' => 'Finalizado',
        'cancelado' => 'Cancelado'
    ];

    $linhas = [];
    $recentes = lista("SELECT a.id, a.status, p.nome, t.imc, t.risco_id, r.nome risco
                       FROM triagens t
                       JOIN atendimentos a ON a.id = t.atendimento_id
                       JOIN pacientes p ON p.id = a.paciente_id
                       JOIN risco r ON r.id = t.risco_id
                       WHERE t.enfermeiro_id = ?
                       ORDER BY t.id DESC
                       LIMIT 15", [$meuId]);

    foreach ($recentes as $item) {

        $acao = '';
        if ($item['status'] == 'aguardando_consulta') {
            $acao = '<a href="?a=' . $item['id'] . '&editar=1">Corrigir</a>';
        }

        $linhas[] = [
            $item['id'],
            e($item['nome']),
            '<span class="tag r' . $item['risco_id'] . '">' . e($item['risco']) . '</span>',
            $item['imc'],
            '<span class="tag">' . $nomesStatus[$item['status']] . '</span>',
            $acao
        ];
    }
    echo tabela(['Nº', 'Paciente', 'Risco', 'IMC', 'Situação', 'Ação'], $linhas);

    foot();
    exit;
}

function valor($triagem, $chave) {
    return $triagem[$chave] ?? '';
}

if ($triagem) {
    $subtitulo = 'Corrija os dados enquanto o paciente ainda aguarda a consulta. O IMC é recalculado.';
    $tituloFieldset = 'Corrigir triagem — ';
    $textoBotao = 'Salvar correção';
} else {
    $subtitulo = 'Registre sinais vitais, alergias e o grau de risco. O IMC é calculado automaticamente.';
    $tituloFieldset = 'Paciente: ';
    $textoBotao = 'Salvar triagem';
}

head('Triagem clínica', $subtitulo);

echo '<form method="post">';
echo '<fieldset>';
echo '<legend>' . $tituloFieldset . e($atendimento['nome']) . '</legend>';
echo csrf();

echo campo('Temperatura (°C)', 'temperatura', valor($triagem, 'temperatura'), 'required inputmode="decimal" placeholder="36.5"');
echo campo('Pressão arterial', 'pressao', valor($triagem, 'pressao'), 'required maxlength="10" placeholder="120/80"');
echo campo('Frequência cardíaca (bpm)', 'fc', valor($triagem, 'freq_cardiaca'), 'required inputmode="numeric"');
echo campo('Frequência respiratória (rpm)', 'fr', valor($triagem, 'freq_respiratoria'), 'required inputmode="numeric"');
echo campo('Teste de glicemia (mg/dL)', 'glicemia', valor($triagem, 'glicemia'), 'required inputmode="numeric"');
echo campo('Peso (kg)', 'peso', valor($triagem, 'peso'), 'required inputmode="decimal" oninput="imc()"');
echo campo('Altura (m)', 'altura', valor($triagem, 'altura'), 'required inputmode="decimal" placeholder="1.70" oninput="imc()"');
echo campo('IMC (automático)', 'imc', valor($triagem, 'imc'), 'readonly');
echo campo('Alergias', 'alergias', valor($triagem, 'alergias'), 'required maxlength="255" placeholder="Informe \'Nenhuma\' se não houver"', true);
echo campo('Comorbidades', 'comorbidades', valor($triagem, 'comorbidades'), 'required maxlength="255"', true);
echo campo('Observações', 'observacoes', valor($triagem, 'observacoes'), 'required maxlength="500"', true);
echo selecao('Grau de risco', 'risco_id', mapa("SELECT id, nome FROM risco ORDER BY id"), valor($triagem, 'risco_id'), true, true);
echo botoes($textoBotao);

echo '</fieldset>';
echo '</form>';

echo '<script>';
echo 'function imc() {';
echo '  let p = parseFloat(peso.value.replace(",", "."));';
echo '  let h = parseFloat(altura.value.replace(",", "."));';
echo '  if (h > 3) h = h / 100;';
echo '  document.getElementById("imc").value = (p > 0 && h > 0) ? (p / (h * h)).toFixed(2) : "";';
echo '}';
echo '</script>';

foot();
