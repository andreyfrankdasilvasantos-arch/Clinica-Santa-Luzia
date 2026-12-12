<?php

function pdfGerar(array $linhas) {

    $paginas = [];
    $paginaAtual = [];

    foreach ($linhas as [$texto, $negrito]) {
        if ($texto === '') {
            $partes = [''];
        } else {

            $largura = $negrito ? 70 : 95;
            $partes = explode("\n", wordwrap($texto, $largura, "\n", true));
        }

        foreach ($partes as $parte) {
            if (count($paginaAtual) >= 52) {
                $paginas[] = $paginaAtual;
                $paginaAtual = [];
            }
            $paginaAtual[] = [$parte, $negrito];
        }
    }
    $paginas[] = $paginaAtual;

    $objetos = [
        1 => '<</Type/Catalog/Pages 2 0 R>>',
        3 => '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>',
        4 => '<</Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold/Encoding/WinAnsiEncoding>>'
    ];
    $listaPaginas = [];
    $numero = 5;

    foreach ($paginas as $linhasDaPagina) {
        $conteudo = 'BT 50 800 Td 14 TL ';

        foreach ($linhasDaPagina as [$texto, $negrito]) {
            $fonte = $negrito ? 2 : 1;
            $tamanho = $negrito ? 11 : 10;

            $textoPdf = iconv('UTF-8', 'CP1252//TRANSLIT', $texto);
            $textoPdf = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $textoPdf);

            $conteudo .= '/F' . $fonte . ' ' . $tamanho . ' Tf (' . $textoPdf . ') Tj T* ';
        }

        $objetos[$numero] = '<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<</Font<</F1 3 0 R/F2 4 0 R>>>>/Contents ' . ($numero + 1) . ' 0 R>>';
        $objetos[$numero + 1] = '<</Length ' . strlen($conteudo . 'ET') . ">>\nstream\n" . $conteudo . "ET\nendstream";

        $listaPaginas[] = $numero . ' 0 R';
        $numero += 2;
    }

    $objetos[2] = '<</Type/Pages/Kids[' . implode(' ', $listaPaginas) . ']/Count ' . count($listaPaginas) . '>>';
    ksort($objetos);

    $pdf = "%PDF-1.4\n";
    $posicoes = [];

    foreach ($objetos as $chave => $valor) {
        $posicoes[$chave] = strlen($pdf);
        $pdf .= "$chave 0 obj\n$valor\nendobj\n";
    }

    $inicioXref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";

    foreach ($posicoes as $posicao) {
        $pdf .= sprintf("%010d 00000 n \n", $posicao);
    }

    $pdf .= "trailer\n<</Size " . (count($objetos) + 1) . "/Root 1 0 R>>\n";
    $pdf .= "startxref\n$inicioXref\n%%EOF";

    return $pdf;
}

require_once 'inc.php';
auth([3, 4]);

$d = lista("SELECT a.id, a.data_abertura, p.*, ec.nome ecivil, ci.nome cidade, t.*, r.nome risco, c.*,
                   CONCAT(m.nome,' ',m.sobrenome) medico, m.numero_conselho, m.orgao,
                   CONCAT(en.nome,' ',en.sobrenome) enfermeiro
            FROM atendimentos a
            JOIN pacientes p ON p.id = a.paciente_id
            JOIN ecivil ec ON ec.id = p.ecivil_id
            JOIN cidades ci ON ci.id = p.cidade_id
            JOIN triagens t ON t.atendimento_id = a.id
            JOIN risco r ON r.id = t.risco_id
            JOIN consultas c ON c.atendimento_id = a.id
            JOIN funcionarios m ON m.id = c.medico_id
            JOIN funcionarios en ON en.id = t.enfermeiro_id
            WHERE a.id = ? AND a.status = 'finalizado'", [(int)($_GET['a'] ?? 0)])[0] ?? null;

if (!$d) {
    die('Atendimento não encontrado ou não finalizado.');
}

if (isset($_GET['pdf'])) {
    $linhas = [];
    $linhas[] = ['Clínica Santa Luzia - Resumo do atendimento #' . $d['id'], 1];
    $linhas[] = ['', 0];

    $secao = function ($titulo, $itens) use (&$linhas) {
        $linhas[] = [$titulo, 1];
        foreach ($itens as $nome => $valor) {
            $linhas[] = ["$nome: $valor", 0];
        }
        $linhas[] = ['', 0];
    };

    $secao('PACIENTE', [
        'Nome' => $d['nome'],
        'CPF' => $d['cpf'],
        'CNS' => $d['cns'],
        'Nascimento' => dt($d['data_nascimento']),
        'Genero' => $d['genero'],
        'Estado civil' => $d['ecivil'],
        'Naturalidade' => $d['cidade'],
        'Telefone' => $d['telefone']
    ]);

    $secao('TRIAGEM - ' . $d['risco'], [
        'Temperatura' => $d['temperatura'] . ' C',
        'Pressao' => $d['pressao'],
        'FC / FR' => $d['freq_cardiaca'] . ' / ' . $d['freq_respiratoria'],
        'Glicemia' => $d['glicemia'],
        'Peso / Altura' => $d['peso'] . ' kg / ' . $d['altura'] . ' m',
        'IMC' => $d['imc'],
        'Alergias' => $d['alergias'],
        'Comorbidades' => $d['comorbidades'],
        'Observacoes' => $d['observacoes'],
        'Enfermeiro(a)' => $d['enfermeiro']
    ]);

    $secao('CONSULTA', [
        'Queixa principal' => $d['queixa'],
        'Anamnese' => $d['anamnese'],
        'CID' => $d['cid'],
        'Diagnostico' => $d['diagnostico'],
        'Relato do diagnostico' => $d['relato'],
        'Medicamento' => $d['medicamento'],
        'Data' => dt($d['data_atendimento']),
        'Horario final' => substr($d['horario_final'], 0, 5),
        'Medico(a)' => $d['medico'] . ' - ' . $d['orgao'] . ' ' . $d['numero_conselho']
    ]);

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="atendimento_' . $d['id'] . '.pdf"');
    echo pdfGerar($linhas);
    exit;
}

head('Resumo do atendimento #' . $d['id'], 'Documento emitido ao final da consulta.');

function linha($titulo, $valor) {
    return '<div><b>' . $titulo . ':</b> ' . e($valor) . '</div>';
}

echo '<div class="nao-imprimir">';
echo '<a class="btn btn-primario" style="text-decoration:none;display:inline-block" href="?a=' . $d['id'] . '&pdf=1" target="_blank">Baixar PDF</a> ';
echo '<button class="btn btn-secundario" onclick="print()">Imprimir</button>';
echo '</div>';

echo '<fieldset>';
echo '<legend>Paciente</legend>';
echo '<div class="resumo">';
echo linha('Nome', $d['nome']);
echo linha('CPF', $d['cpf']);
echo linha('CNS', $d['cns']);
echo linha('Nascimento', dt($d['data_nascimento']));
echo linha('Gênero', $d['genero']);
echo linha('Estado civil', $d['ecivil']);
echo linha('Naturalidade', $d['cidade']);
echo linha('Telefone', $d['telefone']);
echo '</div>';
echo '</fieldset>';

echo '<fieldset>';
echo '<legend>Triagem — ' . e($d['risco']) . '</legend>';
echo '<div class="resumo">';
echo linha('Temperatura', $d['temperatura'] . ' °C');
echo linha('Pressão', $d['pressao']);
echo linha('FC / FR', $d['freq_cardiaca'] . ' / ' . $d['freq_respiratoria']);
echo linha('Glicemia', $d['glicemia']);
echo linha('Peso / Altura', $d['peso'] . ' kg / ' . $d['altura'] . ' m');
echo linha('IMC', $d['imc']);
echo linha('Alergias', $d['alergias']);
echo linha('Comorbidades', $d['comorbidades']);
echo linha('Observações', $d['observacoes']);
echo linha('Enfermeiro(a)', $d['enfermeiro']);
echo '</div>';
echo '</fieldset>';

echo '<fieldset>';
echo '<legend>Consulta</legend>';
echo '<div class="resumo">';
echo linha('Queixa principal', $d['queixa']);
echo linha('CID', $d['cid']);
echo linha('Diagnóstico', $d['diagnostico']);
echo linha('Medicamento', $d['medicamento']);
echo linha('Data', dt($d['data_atendimento']));
echo linha('Horário final', substr($d['horario_final'], 0, 5));
echo '<div style="grid-column:1/-1"><b>Anamnese:</b><br>' . nl2br(e($d['anamnese'])) . '</div>';
echo '<div style="grid-column:1/-1"><b>Relato do diagnóstico:</b><br>' . nl2br(e($d['relato'])) . '</div>';
echo linha('Médico(a)', $d['medico'] . ' — ' . $d['orgao'] . ' ' . $d['numero_conselho']);
echo '</div>';
echo '</fieldset>';

foot();
