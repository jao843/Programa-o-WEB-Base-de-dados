<?php
// Mostra todos os erros (só para testes)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'config/ligacao.php';

// Vai buscar a lista de tabelas da base de dados
$tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Teste de ligação</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .ok { color: green; font-weight: bold; }
        table { border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 8px 15px; text-align: left; }
        th { background: #eee; }
    </style>
</head>
<body>
    <p class="ok">✅ Ligação à base de dados feita com sucesso!</p>

    <table>
        <tr>
            <th>Tabela</th>
            <th>N.º de registos</th>
        </tr>
        <?php foreach ($tabelas as $tabela): ?>
            <?php $total = $pdo->query("SELECT COUNT(*) FROM `$tabela`")->fetchColumn(); ?>
            <tr>
                <td><?= htmlspecialchars($tabela) ?></td>
                <td><?= $total ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>