<?php

$dbhost = 'localhost';
$dbusername = 'root';
$dbpassword = '';
$dbname = 'atendimentos';

$mysqli = new mysqli($dbhost, $dbusername, $dbpassword, $dbname);

if ($mysqli) {
    echo 'conexão estabelecida';
} else {
    echo 'conexão não funcionou';
}
