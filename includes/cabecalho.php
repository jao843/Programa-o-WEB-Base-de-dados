
<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($titulo ?? 'Gestão Hoteleira'); ?></title>
    <link rel="stylesheet" href="css/estilo.css?v=2">
</head>
<body>

<header class="topo">
    <div class="contentor topo-conteudo">
        <a href="index.php" class="logo">Gestão Hoteleira</a>
        <nav class="menu">
            <a href="index.php">Início</a>
            <a href="hoteis.php">Hotéis</a>
            <a href="reservar.php">Reservar</a>

            <?php if (($_SESSION['perfil'] ?? '') == 'admin') { ?>
                <a href="gestao.php">Gestão</a>
            <?php } ?>

            <?php if (utilizadorLigado()) { ?>
                <form action="logout.php" method="post" class="sair">
                    <?php echo campoToken(); ?>
                    <span>Olá, <?php echo htmlspecialchars($_SESSION['nome']); ?><?php if ($_SESSION['perfil'] == 'admin') { echo ' (admin)'; } ?></span>
                    <button type="submit">Sair</button>
                </form>
            <?php } else { ?>
                <a href="login.php">Entrar</a>
            <?php } ?>
        </nav>
    </div>
</header>

<main class="contentor">