<?php
require_once 'inc.php';
auth();

$cargo = $_SESSION['u']['cargo_id'];
$meuId = (int)$_SESSION['u']['id'];

$nomesCargos = ['', 'Administrador', 'Recepcionista', 'Enfermeiro(a)', 'Médico(a)'];

head('Olá, ' . $_SESSION['u']['nome'], 'Perfil: ' . $nomesCargos[$cargo] . '. Use o menu ao lado ou os atalhos abaixo.');

function contar($sql, $parametros = []) {
    return lista($sql, $parametros)[0]['n'];
}

$destaques = [
    1 => ['Gerencie a equipe e acompanhe a clínica', 'Cadastre funcionários, controle os acessos e acompanhe os atendimentos do dia em um só lugar.', 'funcionarios.php', 'Gerenciar funcionários'],
    2 => ['Receba cada paciente com carinho', 'Cadastre pacientes, abra atendimentos e acompanhe a fila de hoje em tempo real.', 'atendimentos.php', 'Abrir atendimento'],
    3 => ['Cuide de quem acabou de chegar', 'Registre os sinais vitais, classifique o risco e encaminhe o paciente para a consulta.', 'triagem.php', 'Iniciar triagem'],
    4 => ['Atenda com atenção e segurança', 'Veja a triagem, registre o diagnóstico e emita o documento do atendimento.', 'consulta.php', 'Ver fila de consultas']
];

[$tituloDestaque, $textoDestaque, $linkDestaque, $botaoDestaque] = $destaques[$cargo];

echo '<section class="hero">';
echo '<div class="hero-texto">';
echo '<span class="hero-etiqueta">' . e($nomesCargos[$cargo]) . '</span>';
echo '<h2>' . e($tituloDestaque) . '</h2>';
echo '<p>' . e($textoDestaque) . '</p>';
echo '<a class="btn btn-primario" href="' . $linkDestaque . '">' . e($botaoDestaque) . '</a>';
echo '</div>';
echo '<div class="hero-arte">' . ilustracaoClinica() . '</div>';
echo '</section>';

$cartoes = [
    1 => [
        ['Funcionários ativos', "SELECT COUNT(*) n FROM funcionarios WHERE status='Ativo'"],
        ['Funcionários inativos', "SELECT COUNT(*) n FROM funcionarios WHERE status='Inativo'"],
        ['Acessos bloqueados agora', "SELECT COUNT(*) n FROM funcionarios WHERE bloqueado_ate > NOW()"],
        ['Atendimentos hoje', "SELECT COUNT(*) n FROM atendimentos WHERE DATE(data_abertura)=CURDATE()"]
    ],
    2 => [
        ['Pacientes cadastrados', "SELECT COUNT(*) n FROM pacientes"],
        ['Aguardando triagem', "SELECT COUNT(*) n FROM atendimentos WHERE status='aguardando_triagem'"],
        ['Atendimentos que abri hoje', "SELECT COUNT(*) n FROM atendimentos WHERE recepcionista_id=? AND DATE(data_abertura)=CURDATE()", [$meuId]]
    ],
    3 => [
        ['Aguardando triagem', "SELECT COUNT(*) n FROM atendimentos WHERE status='aguardando_triagem'"],
        ['Aguardando consulta', "SELECT COUNT(*) n FROM atendimentos WHERE status='aguardando_consulta'"],
        ['Triagens minhas de hoje', "SELECT COUNT(*) n FROM triagens t JOIN atendimentos a ON a.id=t.atendimento_id WHERE t.enfermeiro_id=? AND DATE(a.data_abertura)=CURDATE()", [$meuId]]
    ],
    4 => [
        ['Aguardando consulta', "SELECT COUNT(*) n FROM atendimentos WHERE status='aguardando_consulta'"],
        ['Emergências na fila', "SELECT COUNT(*) n FROM atendimentos a JOIN triagens t ON t.atendimento_id=a.id WHERE a.status='aguardando_consulta' AND t.risco_id=3"],
        ['Minhas consultas de hoje', "SELECT COUNT(*) n FROM consultas WHERE medico_id=? AND data_atendimento=CURDATE()", [$meuId]]
    ]
];

$iconesCartao = [
    1 => ['funcionarios', 'perfil', 'senha', 'calendario'],
    2 => ['pacientes', 'historico', 'calendario'],
    3 => ['historico', 'consulta', 'triagem'],
    4 => ['historico', 'triagem', 'consulta']
];

echo '<h2 class="titulo-sec">Resumo de hoje</h2>';
echo '<div class="cartoes">';

foreach ($cartoes[$cargo] as $i => $cartao) {
    $titulo = $cartao[0];
    $sql = $cartao[1];
    $parametros = $cartao[2] ?? [];

    echo '<div class="cartao">';
    echo '<span class="cartao-icone">' . icone($iconesCartao[$cargo][$i] ?? 'painel') . '</span>';
    echo '<strong>' . contar($sql, $parametros) . '</strong>';
    echo '<span>' . e($titulo) . '</span>';
    echo '</div>';
}

echo '</div>';

echo '<h2 class="titulo-sec">Atalhos</h2>';
echo '<div class="atalhos">';

foreach (MENU as $arquivo => [$nome, $perfis]) {
    if (in_array($cargo, $perfis) && !in_array($arquivo, ['painel.php', 'senha.php'])) {
        echo '<a class="atalho" href="' . $arquivo . '">';
        echo '<span class="atalho-icone">' . iconeMenu($arquivo) . '</span>';
        echo '<span>' . e($nome) . '</span>';
        echo '</a>';
    }
}

echo '</div>';

$passos = [
    [2, 'Recepção', 'Cadastro do paciente e abertura do atendimento'],
    [3, 'Triagem', 'Sinais vitais, alergias e classificação de risco'],
    [4, 'Consulta', 'Diagnóstico, CID e medicamentos'],
    [0, 'Documento', 'Resumo final para imprimir ou salvar em PDF']
];

echo '<h2 class="titulo-sec">Fluxo de atendimento</h2>';
echo '<div class="fluxo">';

foreach ($passos as $i => [$cargoDoPasso, $nomePasso, $descricaoPasso]) {
    $classe = ($cargoDoPasso == $cargo) ? ' ativo' : '';

    echo '<div class="passo' . $classe . '">';
    echo '<span class="passo-num">' . ($i + 1) . '</span>';
    echo '<strong>' . e($nomePasso) . '</strong>';
    echo '<small>' . e($descricaoPasso) . '</small>';
    echo '</div>';
}

echo '</div>';

echo '<div class="infos">';
echo '<div class="info"><span class="atalho-icone">' . icone('senha') . '</span><div><strong>Acesso por perfil</strong><small>Cada cargo vê apenas o que precisa para trabalhar.</small></div></div>';
echo '<div class="info"><span class="atalho-icone">' . icone('backup') . '</span><div><strong>Backup automático</strong><small>Cópia de segurança do banco a cada 2 horas.</small></div></div>';
echo '<div class="info"><span class="atalho-icone">' . icone('historico') . '</span><div><strong>Sessão protegida</strong><small>Encerra sozinha após 5 minutos sem uso.</small></div></div>';
echo '</div>';

foot();
