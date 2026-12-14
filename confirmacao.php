<?php
require 'config/ligacao.php';
require 'includes/funcoes.php';

$id = (int) ($_GET['id'] ?? 0);

// Vai buscar a reserva com o hotel, o quarto e o cliente
$stmt = $pdo->prepare('
    SELECT res.reservation_id, res.expected_checkin_date, res.expected_checkout_date,
           res.number_of_guests, res.daily_price,
           h.name AS hotel, r.number, r.floor,
           c.first_name, c.last_name
    FROM Reservations res
    JOIN Hotels h    ON h.hotel_id = res.hotel_id
    JOIN Rooms r     ON r.room_id = res.room_id
    JOIN Customers c ON c.customer_id = res.customer_id
    WHERE res.reservation_room_id = ?
');
$stmt->execute([$id]);
$reserva = $stmt->fetch();

if (!$reserva) {
    mostrarErros(['Reserva não encontrada.']);
}

$noites = (new DateTime($reserva['expected_checkin_date']))->diff(new DateTime($reserva['expected_checkout_date']))->days;

$titulo = 'Reserva confirmada | Gestão Hoteleira';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2 class="sucesso">✅ Reserva confirmada!</h2>
    <p>Obrigado, <?= htmlspecialchars($reserva['first_name'] . ' ' . $reserva['last_name']) ?>. A tua reserva n.º <strong><?= (int) $reserva['reservation_id'] ?></strong> está feita.</p>

    <div class="resumo">
        <p><strong>Hotel:</strong> <?= htmlspecialchars($reserva['hotel']) ?></p>
        <p><strong>Data de entrada:</strong> <?= date('d/m/Y', strtotime($reserva['expected_checkin_date'])) ?></p>
        <p><strong>Data de saída:</strong> <?= date('d/m/Y', strtotime($reserva['expected_checkout_date'])) ?></p>
        <p><strong>Piso:</strong> <span class="amarelo"><?= (int) $reserva['floor'] ?></span></p>
        <p><strong>Quarto:</strong> <span class="amarelo"><?= htmlspecialchars($reserva['number']) ?></span></p>
        <p><strong>Hóspedes:</strong> <?= (int) $reserva['number_of_guests'] ?></p>
        <p><strong>Total:</strong> <?= euros($reserva['daily_price'] * $noites) ?> (<?= $noites ?> noite(s))</p>
    </div>

    <a href="index.php" class="botao">Voltar ao início</a>
</section>

<?php include 'includes/rodape.php'; ?>