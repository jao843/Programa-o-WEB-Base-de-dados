<?php
require 'config/ligacao.php';

$titulo = 'Hotéis';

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

    <div class="grelha">
        <?php foreach ($hoteis as $hotel) { ?>
            <div class="cartao">
                <h3><?php echo htmlspecialchars($hotel['name']); ?></h3>
                <p>Morada: <?php echo htmlspecialchars($hotel['address']); ?></p>
                <p>Local: <?php echo htmlspecialchars($hotel['postal_code']); ?> <?php echo htmlspecialchars($hotel['city']); ?> (<?php echo htmlspecialchars($hotel['region']); ?>)</p>
                <p>Telefone: <?php echo htmlspecialchars($hotel['phone']); ?></p>
                <p>Quartos: <?php echo $hotel['number_of_rooms']; ?></p>
                <?php if ($hotel['source_average_rating'] != null) { ?>
                    <p>Classificação: <?php echo $hotel['source_average_rating']; ?></p>
                <?php } ?>
                <a href="reservar.php?hotel_id=<?php echo $hotel['hotel_id']; ?>" class="botao botao-pequeno">Reservar aqui</a>
            </div>
        <?php } ?>
    </div>
</section>

<?php include 'includes/rodape.php'; ?>