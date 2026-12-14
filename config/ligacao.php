<?php
// Descobre onde o site está a correr
$endereco = $_SERVER['HTTP_HOST'];

if (strpos($endereco, 'localhost') === 0) {
    // No teu PC (Workbench)
    $host = 'localhost';
    $porta = '3306';
    $baseDados = 'u506280443_rubjoabd';
    $utilizador = 'u506280443_rubjoa';
    $password = '$v9@BK0VHO';
} else {
    // Online na Hostinger
    $host = 'localhost';
    $porta = '3306';
    $baseDados = 'u506280443_rubjoabd';
    $utilizador = 'u506280443_rubjoa';
    $password = '$v9@BK0VHO';
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;dbname=$baseDados;charset=utf8mb4",
        $utilizador,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die('Erro na ligação à base de dados: ' . $e->getMessage());
}