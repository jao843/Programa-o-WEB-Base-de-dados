<?php
require 'config/ligacao.php';
require 'includes/funcoes.php';
require 'includes/auth.php';

// Só aceita dados enviados pelo formulário
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: reservar.php');
    exit;
}

// Dados do formulário
$hotel_id = (int) ($_POST['hotel_id'] ?? 0);
$room_id = (int) ($_POST['room_id'] ?? 0);
$checkin = $_POST['checkin'] ?? '';
$checkout = $_POST['checkout'] ?? '';
$adultos = (int) ($_POST['adults'] ?? 0);
$criancas = (int) ($_POST['children'] ?? 0);
$nome = trim($_POST['first_name'] ?? '');
$apelido = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefone = trim($_POST['phone'] ?? '');
$nascimento = $_POST['birth_date'] ?? '';

// Notas: só são aceites se quem faz a reserva for admin
$notas = null;
if (eAdmin($pdo)) {
    $notas = trim(str_replace("\r\n", "\n", $_POST['notes'] ?? ''));
    if ($notas === '') {
        $notas = null;
    }
}

// Validar
$erros = array();

if ($notas !== null && mb_strlen($notas) > 500) {
    $erros[] = 'As notas não podem ter mais de 500 caracteres.';
}

if ($room_id < 1) {
    $erros[] = 'Escolhe um quarto.';
}

if (strtotime($checkin) === false || $checkin < date('Y-m-d')) {
    $erros[] = 'A data de entrada não é válida.';
}

if (strtotime($checkout) === false || $checkout <= $checkin) {
    $erros[] = 'A data de saída não é válida.';
}

if ($adultos < 1 || $adultos > 10 || $criancas < 0 || $criancas > 10) {
    $erros[] = 'O número de hóspedes não é válido.';
}

if ($nome == '' || strlen($nome) > 100) {
    $erros[] = 'O primeiro nome é obrigatório.';
}

if ($apelido == '' || strlen($apelido) > 100) {
    $erros[] = 'O último nome é obrigatório.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'O email não é válido.';
}

// Telefone: só números, espaços e um + no início (entre 9 e 20 caracteres)
if (!preg_match('/^\+?[0-9 ]{9,20}$/', $telefone)) {
    $erros[] = 'O número de telefone não é válido.';
}

if (strtotime($nascimento) === false || $nascimento >= date('Y-m-d')) {
    $erros[] = 'A data de nascimento não é válida.';
}

if (count($erros) > 0) {
    mostrarErros($erros);
}

$hospedes = $adultos + $criancas;

// Ver se o quarto existe, é deste hotel e está disponível
$stmt = $pdo->prepare('SELECT * FROM Rooms WHERE room_id = ? AND hotel_id = ?');
$stmt->execute([$room_id, $hotel_id]);
$quarto = $stmt->fetch();

if (!$quarto) {
    mostrarErros(array('Esse quarto não existe neste hotel.'));
}

if ($quarto['room_status_id'] == 3) {
    mostrarErros(array('Esse quarto está indisponível.'));
}

if ($quarto['capacity'] < $hospedes) {
    mostrarErros(array('Esse quarto não tem capacidade para tantos hóspedes.'));
}

// Ver se já há uma reserva (não cancelada) nas mesmas datas
$stmt = $pdo->prepare('
    SELECT COUNT(*) FROM Reservations
    WHERE room_id = ?
    AND reservation_status_id <> 3
    AND expected_checkin_date < ?
    AND expected_checkout_date > ?
');
$stmt->execute([$room_id, $checkout, $checkin]);

if ($stmt->fetchColumn() > 0) {
    mostrarErros(array('Esse quarto já está reservado nessas datas. Escolhe outro.'));
}

// Cliente: se o email já existe usa esse cliente (e atualiza o telefone), senão cria um novo
$stmt = $pdo->prepare('SELECT customer_id FROM Customers WHERE email = ?');
$stmt->execute([$email]);
$cliente = $stmt->fetch();

if ($cliente) {
    $cliente_id = $cliente['customer_id'];

    $stmt = $pdo->prepare('UPDATE Customers SET phone = ? WHERE customer_id = ?');
    $stmt->execute([$telefone, $cliente_id]);
} else {
    $stmt = $pdo->prepare('
        INSERT INTO Customers (first_name, last_name, birth_date, email, phone, pass)
        VALUES (?, ?, ?, ?, ?, \'\')
    ');
    $stmt->execute([$nome, $apelido, $nascimento, $email, $telefone]);
    $cliente_id = $pdo->lastInsertId();
}

// Criar a reserva (estado 2 = Confirmed)
// Criar a reserva
$stmt = $pdo->prepare('
    INSERT INTO Reservations
        (customer_id, reservation_status_id, room_id, hotel_id, reservation_date,
         expected_checkin_date, expected_checkout_date, number_of_guests,
         adults, children, daily_price, notes)
    VALUES (?, 1, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)
');
$stmt->execute([
    $cliente_id,
    $room_id,
    $hotel_id,
    $checkin,
    $checkout,
    $hospedes,
    $adultos,
    $criancas,
    precoDiaria($quarto['room_type_id']),
    $notas
]);
$reserva_id = $pdo->lastInsertId();

// Cada reserva tem só 1 quarto, por isso o reservation_id é igual ao id da linha
$stmt = $pdo->prepare('UPDATE Reservations SET reservation_id = ? WHERE reservation_room_id = ?');
$stmt->execute([$reserva_id, $reserva_id]);

// Ir para a página de confirmação
header('Location: confirmacao.php?id=' . $reserva_id);
exit;