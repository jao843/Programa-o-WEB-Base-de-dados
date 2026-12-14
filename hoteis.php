<?php
require 'config/ligacao.php';

$titulo = 'Hotéis | Gestão Hoteleira';

// Todos os hotéis com a morada completa
$hoteis = $pdo->query('
    SELECT h.hotel_id, h.name, h.address, h.phone, h.number_of_rooms,
           h.source_average_rating, l.city, l.region, l.postal_code
    FROM Hotels h
    LEFT JOIN Locations l ON l.location_id = h.location_id
    ORDER BY h.name
')->fetchAll();

include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Hotéis</h2>

    <?php if (count($hoteis) === 0): ?>
        <p>Ainda não há hotéis registados.</p>
    <?php else: ?>
        <div class="grelha">
            <?php foreach ($hoteis as $hotel): ?>
                <div class="cartao">
                    <h3><?= htmlspecialchars($hotel['name']) ?></h3>
                    <p>🏠 <?= htmlspecialchars($hotel['address'] ?? '') ?></p>
                    <p>📍 <?= htmlspecialchars($hotel['postal_code'] ?? '') ?> <?= htmlspecialchars($hotel['city'] ?? '') ?>, <?= htmlspecialchars($hotel['region'] ?? '') ?></p>
                    <p>📞 <?= htmlspecialchars($hotel['phone'] ?? '') ?></p>
                    <p>🛏️ <?= (int) $hotel['number_of_rooms'] ?> quartos</p>
                    <?php if ($hotel['source_average_rating'] !== null): ?>
                        <p>⭐ <?= number_format($hotel['source_average_rating'], 1, ',', '') ?> / 5</p>
                    <?php endif; ?>
                    <a href="reservar.php?hotel_id=<?= (int) $hotel['hotel_id'] ?>" class="botao botao-pequeno">Reservar aqui</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include 'includes/rodape.php'; ?>