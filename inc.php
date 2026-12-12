<?php

date_default_timezone_set('America/Fortaleza');
session_start();
require_once 'conexao.php';

const MENU = [
    'painel.php'       => ['Início', [1, 2, 3, 4]],
    'funcionarios.php' => ['Funcionários', [1]],
    'auxiliares.php'   => ['Cargos e tabelas auxiliares', [1]],
    'pacientes.php'    => ['Pacientes', [2]],
    'atendimentos.php' => ['Atendimentos', [2]],
    'triagem.php'      => ['Triagem', [3]],
    'consulta.php'     => ['Consultas', [4]],
    'relatorio.php'    => ['Relatório de atendimentos', [1]],
    'backup.php'       => ['Backup do banco', [1]],
    'perfil.php'       => ['Meu perfil', [1, 2, 3, 4]],
    'senha.php'        => ['Alterar senha', [1, 2, 3, 4]],
    'historico.php'    => ['Histórico do paciente', [3, 4]]
];

if (isset($_SESSION['t']) && time() - $_SESSION['t'] > 300) {
    session_unset();
    $_SESSION['m'] = 'Sessão encerrada após 5 minutos de inatividade.';
}
$_SESSION['t'] = time();

$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    die('Requisição inválida. Recarregue a página.');
}

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function soNum($valor) {
    return preg_replace('/\D/', '', (string)$valor);
}

function dt($valor) {
    if ($valor) {
        return date('d/m/Y', strtotime($valor));
    }
    return '';
}

function validarCpf($cpf) {
    $cpf = soNum($cpf);

    if (strlen($cpf) != 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;

        if ($cpf[$t] != $digito) {
            return false;
        }
    }
    return true;
}

function filtro($rotulo, $nome, $opcoes, $valor = '') {
    $html = '<div class="campo">';
    $html .= '<label for="' . $nome . '">' . $rotulo . '</label>';
    $html .= '<select id="' . $nome . '" name="' . $nome . '">';
    $html .= '<option value="">Todos</option>';

    foreach ($opcoes as $chave => $texto) {
        $marcado = ((string)$chave === (string)$valor) ? ' selected' : '';
        $html .= '<option value="' . e($chave) . '"' . $marcado . '>' . e($texto) . '</option>';
    }

    $html .= '</select></div>';
    return $html;
}

function flash($mensagem, $url) {
    $_SESSION['m'] = $mensagem;
    header("Location: $url");
    exit;
}

function auth(array $perfis = []) {
    if (empty($_SESSION['u'])) {
        header('Location: index.php');
        exit;
    }

    $func = lista("SELECT nome, cargo_id, status FROM funcionarios WHERE id = ?", [$_SESSION['u']['id']])[0] ?? null;

    if (!$func || $func['status'] !== 'Ativo') {
        session_unset();
        $_SESSION['m'] = 'Seu acesso foi desativado. Procure o administrador.';
        header('Location: index.php');
        exit;
    }

    $_SESSION['u']['nome'] = $func['nome'];
    $_SESSION['u']['cargo_id'] = (int)$func['cargo_id'];

    backupAutomatico();

    if ($perfis && !in_array($_SESSION['u']['cargo_id'], $perfis)) {
        http_response_code(403);
        die('Acesso negado para o seu perfil.');
    }
}

function fazerBackup() {
    global $pdo;

    $pasta = __DIR__ . '/backups/' . date('Y-m-d_H-i-s');
    mkdir($pasta, 0775, true);

    @file_put_contents(__DIR__ . '/backups/.htaccess', "Require all denied\nDeny from all\n");

    $sql = "SET FOREIGN_KEY_CHECKS=0;\n";
    $tabelas = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tabelas as $tabela) {
        $sql .= "DROP TABLE IF EXISTS `$tabela`;\n";
        $sql .= $pdo->query("SHOW CREATE TABLE `$tabela`")->fetch()['Create Table'] . ";\n";

        foreach ($pdo->query("SELECT * FROM `$tabela`") as $linha) {
            $valores = [];
            foreach ($linha as $v) {
                $valores[] = ($v === null) ? 'NULL' : $pdo->quote($v);
            }
            $sql .= "INSERT INTO `$tabela` VALUES (" . implode(',', $valores) . ");\n";
        }
    }

    file_put_contents("$pasta/clinica.sql", $sql . "SET FOREIGN_KEY_CHECKS=1;\n");
    touch(__DIR__ . '/backups/ultimo.txt');

    return basename($pasta);
}

function backupAutomatico() {
    $arquivo = __DIR__ . '/backups/ultimo.txt';

    if (!file_exists($arquivo) || time() - filemtime($arquivo) > 7200) {
        if (!is_dir(__DIR__ . '/backups')) {
            mkdir(__DIR__ . '/backups', 0775, true);
        }
        touch($arquivo);

        try {
            fazerBackup();
        } catch (Throwable $erro) {
            error_log('Backup: ' . $erro->getMessage());
        }
    }
}

function csrf() {
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function campo($rotulo, $nome, $valor = '', $extra = '', $span = false, $tipo = 'text') {
    $asterisco = '';
    if (str_contains($extra, 'required')) {
        $asterisco = ' <span class="obrig">*</span>';
    }

    $atributoTipo = '';
    if (!str_contains($extra, 'type="')) {
        $atributoTipo = 'type="' . $tipo . '"';
    }

    $classe = 'campo' . ($span ? ' span-2' : '');

    $html = '<div class="' . $classe . '">';
    $html .= '<label for="' . $nome . '">' . $rotulo . $asterisco . '</label>';
    $html .= '<input ' . $atributoTipo . ' id="' . $nome . '" name="' . $nome . '" value="' . e($valor) . '" ' . $extra . '>';
    $html .= '</div>';
    return $html;
}

function selecao($rotulo, $nome, $opcoes, $valor = '', $obrigatorio = true, $span = false) {
    $classe = 'campo' . ($span ? ' span-2' : '');
    $asterisco = $obrigatorio ? ' <span class="obrig">*</span>' : '';
    $required = $obrigatorio ? ' required' : '';
    $textoVazio = $obrigatorio ? 'Selecione' : 'Não informado';

    $html = '<div class="' . $classe . '">';
    $html .= '<label for="' . $nome . '">' . $rotulo . $asterisco . '</label>';
    $html .= '<select id="' . $nome . '" name="' . $nome . '"' . $required . '>';
    $html .= '<option value="">' . $textoVazio . '</option>';

    foreach ($opcoes as $chave => $texto) {
        $marcado = ((string)$chave === (string)$valor) ? ' selected' : '';
        $html .= '<option value="' . e($chave) . '"' . $marcado . '>' . e($texto) . '</option>';
    }

    $html .= '</select></div>';
    return $html;
}

function botoes($texto = 'Salvar') {
    $html = '<div class="acoes span-2">';
    $html .= '<button type="reset" class="btn btn-secundario">Limpar campos</button>';
    $html .= '<button type="submit" class="btn btn-primario">' . $texto . '</button>';
    $html .= '</div>';
    return $html;
}

function btnPost($acao, $id, $texto, $confirmacao = '') {
    $onsubmit = '';
    if ($confirmacao) {
        $onsubmit = 'onsubmit="return confirm(\'' . $confirmacao . '\')"';
    }

    $html = '<form method="post" style="display:inline" ' . $onsubmit . '>';
    $html .= csrf();
    $html .= '<input type="hidden" name="acao" value="' . $acao . '">';
    $html .= '<input type="hidden" name="id" value="' . (int)$id . '">';
    $html .= '<button class="btn-mini">' . $texto . '</button>';
    $html .= '</form>';
    return $html;
}

function lista($sql, $parametros = []) {
    global $pdo;

    $comando = $pdo->prepare($sql);
    $comando->execute($parametros);
    return $comando->fetchAll();
}

function mapa($sql) {
    global $pdo;

    $resultado = [];
    $linhas = $pdo->query($sql)->fetchAll(PDO::FETCH_NUM);

    foreach ($linhas as $linha) {
        $resultado[$linha[0]] = $linha[1];
    }
    return $resultado;
}

const ICONE_DO_MENU = [
    'painel.php' => 'painel',
    'funcionarios.php' => 'funcionarios',
    'auxiliares.php' => 'tabelas',
    'pacientes.php' => 'pacientes',
    'atendimentos.php' => 'atendimentos',
    'triagem.php' => 'triagem',
    'consulta.php' => 'consulta',
    'relatorio.php' => 'relatorio',
    'backup.php' => 'backup',
    'perfil.php' => 'perfil',
    'senha.php' => 'senha',
    'historico.php' => 'historico'
];

function icone($nome, $tamanho = 20) {
    $caminhos = [
        'painel' => 'M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6',
        'funcionarios' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M2 21c0-4 3-6 7-6s7 2 7 6M17 5a4 4 0 0 1 0 7M19 15c2 .8 3 2.6 3 6',
        'tabelas' => 'M4 6h16M4 12h16M4 18h10',
        'pacientes' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M2 21c0-4 3-6 7-6s7 2 7 6M19 8v6M16 11h6',
        'atendimentos' => 'M9 4h6v3H9zM7 5H5v16h14V5h-2M9 12h6M9 16h5',
        'triagem' => 'M3 12h4l3-8 4 16 3-8h4',
        'consulta' => 'M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 10c0 6-8 11-8 11z',
        'relatorio' => 'M4 20V10M10 20V4M16 20v-8M2 20h20',
        'backup' => 'M4 6c0-2 16-2 16 0s-16 2-16 0v12c0 2 16 2 16 0V6M4 12c0 2 16 2 16 0',
        'perfil' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21c0-4 3.5-6 8-6s8 2 8 6',
        'senha' => 'M6 11h12v10H6zM8 11V7a4 4 0 0 1 8 0v4',
        'historico' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18M12 7v5l3 2',
        'calendario' => 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4',
        'sair' => 'M9 21H4V3h5M16 17l5-5-5-5M21 12H9'
    ];

    $caminho = $caminhos[$nome] ?? $caminhos['painel'];

    return '<svg class="ico" viewBox="0 0 24 24" width="' . $tamanho . '" height="' . $tamanho . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $caminho . '"/></svg>';
}

function iconeMenu($arquivo) {
    return icone(ICONE_DO_MENU[$arquivo] ?? 'painel');
}

function dataExtensa() {
    $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    return ucfirst($dias[(int)date('w')]) . ', ' . date('j') . ' de ' . $meses[(int)date('n')] . ' de ' . date('Y');
}

function ilustracaoClinica() {
    return <<<'SVG'
<svg class="arte" viewBox="0 0 520 400" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Fachada da Clínica Santa Luzia">
<circle cx="425" cy="78" r="64" fill="#f5a524" opacity=".18"/>
<circle cx="425" cy="78" r="42" fill="#f5a524"/>
<g fill="#fff" opacity=".2">
<ellipse cx="110" cy="86" rx="46" ry="15"/><ellipse cx="140" cy="74" rx="30" ry="15"/><ellipse cx="84" cy="78" rx="26" ry="11"/>
<ellipse cx="320" cy="44" rx="36" ry="11"/><ellipse cx="342" cy="36" rx="22" ry="11"/>
</g>
<g stroke-linecap="round" fill="none">
<path d="M56 140v18M47 149h18" stroke="#fff" stroke-width="4" opacity=".55"/>
<path d="M190 52v14M183 59h14" stroke="#f5a524" stroke-width="3.5" opacity=".9"/>
<path d="M486 168v16M478 176h16" stroke="#fff" stroke-width="4" opacity=".5"/>
</g>
<path d="M468 142s-14-9-14-17a8 8 0 0 1 14-5 8 8 0 0 1 14 5c0 8-14 17-14 17z" fill="#fff" opacity=".55"/>
<path d="M0 318C80 282 170 292 260 314C350 336 430 292 520 308V400H0Z" fill="#15888d"/>
<path d="M0 346C100 318 200 334 300 346C400 358 460 334 520 340V400H0Z" fill="#25a39f"/>
<rect x="58" y="198" width="72" height="14" rx="6" fill="#0a4a52"/>
<rect x="64" y="208" width="60" height="148" rx="4" fill="#e6f4f4"/>
<rect x="390" y="198" width="72" height="14" rx="6" fill="#0a4a52"/>
<rect x="396" y="208" width="60" height="148" rx="4" fill="#e6f4f4"/>
<rect x="76" y="226" width="32" height="36" rx="4" fill="#cfeff1" stroke="#0e7c86" stroke-width="2"/>
<rect x="76" y="286" width="32" height="36" rx="4" fill="#cfeff1" stroke="#0e7c86" stroke-width="2"/>
<rect x="412" y="226" width="32" height="36" rx="4" fill="#cfeff1" stroke="#0e7c86" stroke-width="2"/>
<rect x="412" y="286" width="32" height="36" rx="4" fill="#cfeff1" stroke="#0e7c86" stroke-width="2"/>
<rect x="120" y="150" width="280" height="206" rx="8" fill="#fff"/>
<rect x="112" y="140" width="296" height="20" rx="8" fill="#0a4a52"/>
<text x="260" y="155" text-anchor="middle" fill="#fff" font-size="11" font-weight="700" letter-spacing="2.2" font-family="Bricolage Grotesque, Segoe UI, sans-serif">CLÍNICA SANTA LUZIA</text>
<rect x="224" y="84" width="72" height="58" rx="8" fill="#fff"/>
<rect x="216" y="76" width="88" height="14" rx="6" fill="#0a4a52"/>
<circle cx="260" cy="114" r="20" fill="#0e7c86"/>
<rect x="254.5" y="101" width="11" height="26" rx="3" fill="#fff"/>
<rect x="247" y="108.5" width="26" height="11" rx="3" fill="#fff"/>
<g fill="#cfeff1" stroke="#0e7c86" stroke-width="2">
<rect x="136" y="178" width="32" height="38" rx="4"/><rect x="178" y="178" width="32" height="38" rx="4"/>
<rect x="310" y="178" width="32" height="38" rx="4"/><rect x="352" y="178" width="32" height="38" rx="4"/>
<rect x="136" y="232" width="32" height="38" rx="4"/><rect x="178" y="232" width="32" height="38" rx="4"/>
<rect x="310" y="232" width="32" height="38" rx="4"/><rect x="352" y="232" width="32" height="38" rx="4"/>
</g>
<g stroke="#0e7c86" stroke-width="1.5" opacity=".55">
<path d="M152 178v38M194 178v38M326 178v38M368 178v38M152 232v38M194 232v38M326 232v38M368 232v38"/>
</g>
<rect x="232" y="278" width="56" height="78" rx="6" fill="#0e7c86"/>
<rect x="238" y="286" width="21" height="70" fill="#bfeaec"/>
<rect x="261" y="286" width="21" height="70" fill="#bfeaec"/>
<rect x="255" y="318" width="3" height="14" rx="1.5" fill="#0a4a52"/>
<rect x="262" y="318" width="3" height="14" rx="1.5" fill="#0a4a52"/>
<rect x="220" y="262" width="80" height="18" rx="6" fill="#f5a524"/>
<path d="M230 262v18M246 262v18M262 262v18M278 262v18M294 262v18" stroke="#fff" stroke-opacity=".55" stroke-width="5"/>
<path d="M0 362C120 346 220 356 330 358C420 360 470 350 520 354V400H0Z" fill="#43b9a8"/>
<path d="M236 362L196 400H324L284 362Z" fill="#e8f4f4"/>
<rect x="206" y="354" width="108" height="9" rx="3" fill="#e8f4f4"/>
<rect x="30" y="296" width="9" height="66" rx="3" fill="#7a5238"/>
<circle cx="34" cy="276" r="34" fill="#1f8a74"/><circle cx="14" cy="298" r="22" fill="#2aa085"/><circle cx="56" cy="300" r="24" fill="#2aa085"/>
<rect x="482" y="298" width="9" height="64" rx="3" fill="#7a5238"/>
<circle cx="486" cy="278" r="32" fill="#1f8a74"/><circle cx="504" cy="300" r="22" fill="#2aa085"/><circle cx="466" cy="302" r="22" fill="#2aa085"/>
<path d="M207 344c-11-14-9-30 0-38 9 8 11 24 0 38z" fill="#2aa085"/>
<path d="M207 344c-18-4-24-16-22-24 12 0 22 8 22 24z" fill="#1f8a74"/>
<path d="M207 344c18-4 24-16 22-24-12 0-22 8-22 24z" fill="#1f8a74"/>
<path d="M195 342h24l-3 16h-18z" fill="#f5a524"/>
<path d="M313 344c-11-14-9-30 0-38 9 8 11 24 0 38z" fill="#2aa085"/>
<path d="M313 344c-18-4-24-16-22-24 12 0 22 8 22 24z" fill="#1f8a74"/>
<path d="M313 344c18-4 24-16 22-24-12 0-22 8-22 24z" fill="#1f8a74"/>
<path d="M301 342h24l-3 16h-18z" fill="#f5a524"/>
</svg>
SVG;
}

function pulsoSvg() {
    return '<svg class="pulso-linha" viewBox="0 0 160 36" fill="none" aria-hidden="true">'
         . '<path d="M0 18h42l8-14 10 28 10-22 7 8h83" stroke="#fff" stroke-opacity=".22" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
         . '<path class="pulso" d="M0 18h42l8-14 10 28 10-22 7 8h83" stroke="#f5a524" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
         . '</svg>';
}

function head($titulo, $subtitulo = '') {
    $usuario = $_SESSION['u'] ?? null;
    $nomesCargos = ['', 'Administrador', 'Recepcionista', 'Enfermeiro(a)', 'Médico(a)'];
    $cruz = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 4v16M4 12h16"/></svg>';

    echo '<!DOCTYPE html>';
    echo '<html lang="pt-BR">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($titulo) . ' | Clínica Santa Luzia</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="style.css">';
    echo '</head>';
    echo '<body>';
    echo '<div class="' . ($usuario ? 'layout' : 'layout layout-login') . '">';

    echo '<aside class="lateral">';
    echo '<div class="marca">';
    echo '<span class="marca-icone" aria-hidden="true">' . $cruz . '</span>';
    echo '<span class="marca-nome">Clínica Santa Luzia</span>';
    echo '</div>';

    if ($usuario) {
        echo '<ul class="etapas">';

        foreach (MENU as $arquivo => [$nome, $cargos]) {
            if (in_array($usuario['cargo_id'], $cargos)) {
                $classe = '';
                if ($arquivo == basename($_SERVER['SCRIPT_NAME'])) {
                    $classe = ' class="atual"';
                }
                echo '<li><a href="' . $arquivo . '"' . $classe . '>' . iconeMenu($arquivo) . '<span>' . e($nome) . '</span></a></li>';
            }
        }

        echo '<li><a href="logout.php">' . icone('sair') . '<span>Sair</span></a></li>';
        echo '</ul>';

        echo '<div class="lateral-card">';
        echo pulsoSvg();
        echo '<strong>Cuidar de você é a nossa missão</strong>';
        echo '<span>Atendimento de segunda a sexta, das 7h às 19h</span>';
        echo '</div>';
    } else {
        echo '<div class="hero-login">';
        echo '<h2>Cuidado que acolhe, tecnologia que organiza.</h2>';
        echo '<p>Recepção, triagem e consulta em um fluxo único, com segurança e agilidade para toda a equipe.</p>';
        echo '</div>';
        echo '<div class="arte-login">' . ilustracaoClinica() . '</div>';
    }

    echo '</aside>';
    echo '<main class="conteudo"><div class="miolo">';

    echo '<header class="topo">';
    echo '<div class="topo-texto"><h1>' . e($titulo) . '</h1><p>' . $subtitulo . '</p></div>';

    if ($usuario) {
        preg_match('/./u', (string)$usuario['nome'], $letra);
        $inicial = $letra[0] ?? '?';
        $inicial = function_exists('mb_strtoupper') ? mb_strtoupper($inicial, 'UTF-8') : strtoupper($inicial);

        echo '<div class="topo-info">';
        echo '<span class="topo-data">' . e(dataExtensa()) . '</span>';
        echo '<div class="usuario">';
        echo '<span class="avatar">' . e($inicial) . '</span>';
        echo '<div><strong>' . e($usuario['nome']) . '</strong><small>' . e($nomesCargos[$usuario['cargo_id']] ?? '') . '</small></div>';
        echo '</div>';
        echo '</div>';
    }

    echo '</header>';
    echo '<div class="formulario">';

    if (!empty($_SESSION['m'])) {
        echo '<div class="aviso">' . e($_SESSION['m']) . '</div>';
        unset($_SESSION['m']);
    }
}

function foot() {
    $cruz = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 4v16M4 12h16"/></svg>';

    echo '</div></div>';
    echo '<footer class="rodape">';
    echo '<div class="rodape-marca"><span class="marca-icone mini" aria-hidden="true">' . $cruz . '</span><strong>Clínica Santa Luzia</strong></div>';
    echo '<span>Atendimento de segunda a sexta, das 7h às 19h</span>';
    echo '<span>Telefone: (88) 3000-0000</span>';
    echo '<span>© ' . date('Y') . ' Clínica Santa Luzia</span>';
    echo '</footer>';
    echo '</main></div></body></html>';
}

function tabela($cabecalho, $linhas) {
    $html = '<div class="tabela-wrap"><table class="tabela"><thead><tr>';

    foreach ($cabecalho as $titulo) {
        $html .= '<th>' . e($titulo) . '</th>';
    }

    $html .= '</tr></thead><tbody>';

    foreach ($linhas as $linha) {
        $html .= '<tr>';
        foreach ($linha as $celula) {
            $html .= '<td>' . $celula . '</td>';
        }
        $html .= '</tr>';
    }

    if (!$linhas) {
        $html .= '<tr><td colspan="' . count($cabecalho) . '">Nenhum registro.</td></tr>';
    }

    $html .= '</tbody></table></div>';
    return $html;
}
