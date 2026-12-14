<<<<<<< HEAD
<?php require_once __DIR__ . '/auth.php'; ?>
=======
>>>>>>> b98e065deadb6e33a5e4fe66ad1e2fa262cc3f47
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
<<<<<<< HEAD
            <?php if (utilizadorLigado()) { ?>
                <form action="logout.php" method="post" class="sair">
                    <?php echo campoToken(); ?>
                    <span>Olá, <?php echo htmlspecialchars($_SESSION['nome']); ?><?php if ($_SESSION['perfil'] == 'admin') { echo ' (admin)'; } ?></span>
                    <button type="submit">Sair</button>
                </form>
            <?php } else { ?>
                <a href="login.php">Entrar</a>
            <?php } ?>
=======
>>>>>>> b98e065deadb6e33a5e4fe66ad1e2fa262cc3f47
        </nav>
    </div>
</header>

<main class="contentor">