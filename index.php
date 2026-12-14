<?php
require 'config/ligacao.php';

$titulo = 'Início | Gestão Hoteleira';

// Vai buscar os hotéis e a localização de cada um
$hoteis = $pdo->query('
    SELECT h.hotel_id, h.name, h.number_of_rooms, l.city, l.region
    FROM Hotels h
    LEFT JOIN Locations l ON l.location_id = h.location_id
    ORDER BY h.name
')->fetchAll();

include 'includes/cabecalho.php';
?>

<section class="destaque">
    <h1>Encontra o quarto ideal</h1>
    <p>Escolhe o hotel, as datas e reserva em poucos passos.</p>
    <a href="reservar.php" class="botao">Fazer reserva</a>
</section>

<section>
    <h2>Os nossos hotéis</h2>

    <?php if (count($hoteis) === 0): ?>
        <p>Ainda não há hotéis registados.</p>
    <?php else: ?>
        <div class="grelha">
            <?php foreach ($hoteis as $hotel): ?>
                <div class="cartao">
                    <h3><?= htmlspecialchars($hotel['name']) ?></h3>
                    <p>📍 <?= htmlspecialchars($hotel['city'] ?? '') ?>, <?= htmlspecialchars($hotel['region'] ?? '') ?></p>
                    <p>🛏️ <?= (int) $hotel['number_of_rooms'] ?> quartos</p>
                    <a href="reservar.php?hotel_id=<?= (int) $hotel['hotel_id'] ?>" class="botao botao-pequeno">Reservar aqui</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include 'includes/rodape.php'; ?>