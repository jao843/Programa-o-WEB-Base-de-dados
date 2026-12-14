<?php
require 'config/ligacao.php';
require 'includes/funcoes.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT res.reservation_id, res.expected_checkin_date, res.expected_checkout_date,
           res.number_of_guests, res.daily_price,
           h.name AS hotel, r.number, r.floor,
           c.first_name, c.last_name
    FROM Reservations res
    JOIN Hotels h ON h.hotel_id = res.hotel_id
    JOIN Rooms r ON r.room_id = res.room_id
    JOIN Customers c ON c.customer_id = res.customer_id
    WHERE res.reservation_room_id = ?
');
$stmt->execute([$id]);
$reserva = $stmt->fetch();

if (!$reserva) {
    mostrarErros(array('Reserva não encontrada.'));
}

$noites = (strtotime($reserva['expected_checkout_date']) - strtotime($reserva['expected_checkin_date'])) / 86400;

$titulo = 'Reserva confirmada';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2 class="sucesso">Reserva confirmada!</h2>
    <p>Obrigado, <?php echo htmlspecialchars($reserva['first_name'] . ' ' . $reserva['last_name']); ?>. A tua reserva n.º <strong><?php echo $reserva['reservation_id']; ?></strong> está feita.</p>

    <div class="resumo">
        <p><strong>Hotel:</strong> <?php echo htmlspecialchars($reserva['hotel']); ?></p>
        <p><strong>Data de entrada:</strong> <?php echo date('d/m/Y', strtotime($reserva['expected_checkin_date'])); ?></p>
        <p><strong>Data de saída:</strong> <?php echo date('d/m/Y', strtotime($reserva['expected_checkout_date'])); ?></p>
        <p><strong>Piso:</strong> <span class="amarelo"><?php echo $reserva['floor']; ?></span></p>
        <p><strong>Quarto:</strong> <span class="amarelo"><?php echo htmlspecialchars($reserva['number']); ?></span></p>
        <p><strong>Hóspedes:</strong> <?php echo $reserva['number_of_guests']; ?></p>
        <p><strong>Total:</strong> <?php echo euros($reserva['daily_price'] * $noites); ?> (<?php echo $noites; ?> noite(s))</p>
    </div>

    <a href="index.php" class="botao">Voltar ao início</a>
</section>

<?php include 'includes/rodape.php'; ?>