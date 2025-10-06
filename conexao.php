<?php
// Arquivo: conexao.php

$host = 'localhost'; // Servidor do banco de dados
$dbname = 'resturanterebeca'; // O nome correto do seu banco de dados, conforme o arquivo .sql
$user = 'root'; // Seu usuário do MySQL
$pass = ''; // Sua senha do MySQL (vazio)

// Opções para a conexão PDO, garantindo UTF-8 e tratamento de erros
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci'
];

try {
    // Cria a nova instância do PDO para conectar ao banco de dados
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, $options);
} catch (\PDOException $e) {
    // Se a conexão falhar, exibe uma mensagem de erro e encerra o script.
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}
?>