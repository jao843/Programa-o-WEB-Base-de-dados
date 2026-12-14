
<?php
require 'includes/auth.php';
exigirLogin();

$titulo = 'Início';
include 'includes/cabecalho.php';
?>

<section class="destaque">
    <h1>Gestão Hoteleira</h1>
    <p>Consulta os hotéis ou faz a tua reserva.</p>
    <a href="hoteis.php" class="botao">Ver hotéis</a>
    <a href="reservar.php" class="botao">Fazer reserva</a>
</section>

<?php include 'includes/rodape.php'; ?>
