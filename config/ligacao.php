<?php
// Dados de acesso ao MySQL (os mesmos que usas no Workbench)
$host = 'localhost';
$porta = '3306';
$baseDados = 'Gestao_Hoteleira';
$utilizador = 'root';
$password = 'qwerty123';

try {
    // Cria a ligação com PDO
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;dbname=$baseDados;charset=utf8mb4",
        $utilizador,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      // Mostra erros como exceções
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Resultados como arrays com nomes
            PDO::ATTR_EMULATE_PREPARES => false               // Consultas preparadas a sério (proteção SQL Injection)
        ]
    );
} catch (PDOException $e) {
    die('Erro na ligação à base de dados: ' . $e->getMessage());
}