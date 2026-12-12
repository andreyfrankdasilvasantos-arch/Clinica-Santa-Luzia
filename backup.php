<?php

require_once 'inc.php';
auth([1]);

$baixar = $_GET['baixar'] ?? '';
$arquivo = __DIR__ . "/backups/$baixar/clinica.sql";

$nomeValido = preg_match('/^\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}$/', $baixar);

if ($baixar !== '' && $nomeValido && is_file($arquivo)) {
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="clinica_' . $baixar . '.sql"');
    readfile($arquivo);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        flash('Backup criado: ' . fazerBackup(), 'backup.php');
    } catch (Throwable $erro) {
        flash('Falha ao criar backup. Verifique as permissões da pasta.', 'backup.php');
    }
}

head('Backup do banco', 'Cópia de segurança automática a cada 2 horas (quando o sistema está em uso), em pastas nomeadas com data e hora.');

echo '<form method="post">';
echo csrf();
echo '<button class="btn btn-primario">Fazer backup agora</button>';
echo '</form>';

echo '<h2 class="titulo-sec">Backups realizados</h2>';

$pastas = glob(__DIR__ . '/backups/*', GLOB_ONLYDIR) ?: [];
$pastas = array_reverse($pastas);

$linhas = [];

foreach ($pastas as $pasta) {
    $nome = basename($pasta);
    $tamanho = round(@filesize("$pasta/clinica.sql") / 1024, 1);

$linhas[] = [
    e(str_replace('_', ' às ', $nome)),
    $tamanho . ' KB',
    '<a href="?baixar=' . e($nome) . '">Baixar</a>'
    ];
}

echo tabela(['Data e hora', 'Tamanho', 'Ação'], array_slice($linhas, 0, 30));

foot();
