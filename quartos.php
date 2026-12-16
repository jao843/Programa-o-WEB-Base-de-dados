<?php
require 'config/ligacao.php';
require 'includes/funcoes.php';
require 'includes/auth.php';

$dadosCliente = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'birth_date' => ''
];

if (strtotime($checkin) === false) {
    $erros[] = 'A data de entrada não é válida.';
} elseif ($checkin < date('Y-m-d')) {
    $erros[] = 'A data de entrada não pode ser no passado.';
}

if (strtotime($checkout) === false) {
    $erros[] = 'A data de saída não é válida.';
} elseif ($checkout <= $checkin) {
    $erros[] = 'A data de saída tem de ser depois da data de entrada.';
}

if (utilizadorLigado() && ($_SESSION['perfil'] ?? '') == 'cliente') {
    $stmt = $pdo->prepare("
        SELECT first_name, last_name, email, phone, birth_date
        FROM Customers
        WHERE customer_id = ?
    ");

    $stmt->execute([$_SESSION['user_id']]);
    $cliente = $stmt->fetch();

    if ($cliente) {
        $dadosCliente = $cliente;
    }
}


// Dados que vêm do formulário
$hotel_id = (int) ($_GET['hotel_id'] ?? 0);
$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';
$adultos = (int) ($_GET['adults'] ?? 0);
$criancas = (int) ($_GET['children'] ?? 0);

// Validar
$erros = array();

$stmt = $pdo->prepare('SELECT name FROM Hotels WHERE hotel_id = ?');
$stmt->execute([$hotel_id]);
$hotel = $stmt->fetch();

if (!$hotel) {
    $erros[] = 'Escolhe um hotel válido.';
}

if (strtotime($checkin) === false) {
    $erros[] = 'A data de entrada não é válida.';
} elseif ($checkin < date('Y-m-d')) {
    $erros[] = 'A data de entrada não pode ser no passado.';
}

if (strtotime($checkout) === false) {
    $erros[] = 'A data de saída não é válida.';
} elseif ($checkout <= $checkin) {
    $erros[] = 'A data de saída tem de ser depois da data de entrada.';
}

if ($adultos < 1 || $adultos > 10) {
    $erros[] = 'Indica entre 1 e 10 adultos.';
}

if ($criancas < 0 || $criancas > 10) {
    $erros[] = 'Indica entre 0 e 10 crianças.';
}

if (count($erros) > 0) {
    mostrarErros($erros);
}

$hospedes = $adultos + $criancas;
$noites = (strtotime($checkout) - strtotime($checkin)) / 86400;

// Quartos livres: não estão indisponíveis (estado 3) e não têm
// nenhuma reserva (que não esteja cancelada, estado 3) nas mesmas datas
$stmt = $pdo->prepare('
    SELECT r.room_id, r.number, r.floor, r.capacity, r.room_type_id, rt.name AS tipo
    FROM Rooms r
    JOIN Room_Types rt ON rt.room_type_id = r.room_type_id
    WHERE r.hotel_id = ?
    AND r.room_status_id <> 3
    AND r.capacity >= ?
    AND r.room_id NOT IN (
        SELECT room_id FROM Reservations
        WHERE room_id IS NOT NULL
        AND reservation_status_id <> 3
        AND expected_checkin_date < ?
        AND expected_checkout_date > ?
    )
    ORDER BY r.floor, r.number
');
$stmt->execute([$hotel_id, $hospedes, $checkout, $checkin]);
$quartos = $stmt->fetchAll();

$titulo = 'Quartos disponíveis';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Quartos disponíveis</h2>

    <div class="resumo">
        <p><strong>Hotel:</strong> <?php echo htmlspecialchars($hotel['name']); ?></p>
        <p>
            <strong>Entrada:</strong> <?php echo date('d/m/Y', strtotime($checkin)); ?> -
            <strong>Saída:</strong> <?php echo date('d/m/Y', strtotime($checkout)); ?> -
            <strong>Noites:</strong> <?php echo $noites; ?>
        </p>
        <p><strong>Hóspedes:</strong> <?php echo $adultos; ?> adulto(s) e <?php echo $criancas; ?> criança(s)</p>
    </div>

    <?php if (count($quartos) == 0) { ?>
        <p class="aviso">Não há quartos disponíveis para estas datas.</p>
        <a href="reservar.php?hotel_id=<?php echo $hotel_id; ?>" class="botao">Mudar pesquisa</a>
    <?php } else { ?>
        <form action="processar_reserva.php" method="post" class="formulario">
            <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
            <input type="hidden" name="checkin" value="<?php echo htmlspecialchars($checkin); ?>">
            <input type="hidden" name="checkout" value="<?php echo htmlspecialchars($checkout); ?>">
            <input type="hidden" name="adults" value="<?php echo $adultos; ?>">
            <input type="hidden" name="children" value="<?php echo $criancas; ?>">

            <h3>Escolhe o quarto</h3>
            <div class="lista-quartos">
                <?php foreach ($quartos as $i => $quarto) { ?>
                    <?php $preco = precoDiaria($quarto['room_type_id']); ?>
                    <label class="opcao-quarto">
                        <input type="radio" name="room_id" value="<?php echo $quarto['room_id']; ?>" <?php if ($i == 0) { echo 'checked'; } ?>>
                        <span>
                            <strong>Quarto <?php echo htmlspecialchars($quarto['number']); ?></strong>
                            - Piso <?php echo $quarto['floor']; ?>
                            - <?php echo htmlspecialchars($quarto['tipo']); ?>
                            - até <?php echo $quarto['capacity']; ?> pessoa(s)<br>
                            <?php echo euros($preco); ?> por noite - <strong>Total: <?php echo euros($preco * $noites); ?></strong>
                        </span>
                    </label>
                <?php } ?>
            </div>

            <h3>Os teus dados</h3>
            
            <div class="linha">
                    <div>
                        <label for="first_name">Primeiro nome</label>
                        <input type="text" id="first_name" name="first_name"
                            maxlength="100"
                            value="<?php echo htmlspecialchars($dadosCliente['first_name'] ?? ''); ?>"
                            required>
                    </div>

                <div>
                    <label for="last_name">Último nome</label>
                    <input type="text" id="last_name" name="last_name"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($dadosCliente['last_name'] ?? ''); ?>"
                        required>
                </div>
            </div>

            <div class="linha">
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email"
                        maxlength="150"
                        value="<?php echo htmlspecialchars($dadosCliente['email'] ?? ''); ?>"
                        required>
                </div>

                <div>
                    <label for="phone">Número de telefone</label>
                    <input type="tel" id="phone" name="phone"
                        maxlength="30"
                        value="<?php echo htmlspecialchars($dadosCliente['phone'] ?? ''); ?>"
                        required>
                </div>
            </div>

            <div>
                <label for="birth_date">Data de nascimento</label>
                <input type="date" id="birth_date" name="birth_date"
                    max="<?php echo date('Y-m-d'); ?>"
                    value="<?php echo htmlspecialchars($dadosCliente['birth_date'] ?? ''); ?>"
                    required>
            </div>
                <?php if (eAdmin($pdo)) { ?>
                    <div>
                        <label for="notes">Notas (só admin)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="500"></textarea>
                    </div>
                <?php } ?>
            <button type="submit" class="botao">Confirmar reserva</button>
        </form>
    <?php } ?>
</section>

<?php include 'includes/rodape.php'; ?>