<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($titulo ?? 'Gestão Hoteleira'); ?></title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<header class="topo">
    <div class="contentor topo-conteudo">
        <a href="index.php" class="logo">Gestão Hoteleira</a>
        <nav class="menu">
            <a href="index.php">Início</a>
            <a href="hoteis.php">Hotéis</a>
            <a href="reservar.php">Reservar</a>
        </nav>
    </div>
</header>

<main class="contentor">