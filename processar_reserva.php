<?php
require 'config/ligacao.php';
require 'includes/funcoes.php';

// Esta página só aceita dados enviados pelo formulário
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reservar.php');
    exit;
}

// 1. Validar hotel, datas e hóspedes
[$erros, $pesquisa] = validarPesquisa($pdo, $_POST);

// 2. Validar os dados do cliente
$nome       = trim($_POST['first_name'] ?? '');
$apelido    = trim($_POST['last_name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$nascimento = trim($_POST['birth_date'] ?? '');
$quartoId   = (int) ($_POST['room_id'] ?? 0);

if ($nome === '' || mb_strlen($nome) > 100) {
    $erros[] = 'O nome é obrigatório (máx. 100 caracteres).';
}
if ($apelido === '' || mb_strlen($apelido) > 100) {
    $erros[] = 'O apelido é obrigatório (máx. 100 caracteres).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $erros[] = 'O email não é válido.';
}
if (!dataValida($nascimento) || $nascimento >= date('Y-m-d')) {
    $erros[] = 'A data de nascimento não é válida.';
}

if ($erros) {
    mostrarErros($erros);
}

// 3. Confirmar que o quarto continua livre (outra pessoa pode tê-lo reservado entretanto)
$hospedes = $pesquisa['adults'] + $pesquisa['children'];
$livres = quartosDisponiveis($pdo, $pesquisa['hotel_id'], $pesquisa['checkin'], $pesquisa['checkout'], $hospedes);

$quarto = null;
foreach ($livres as $q) {
    if ((int) $q['room_id'] === $quartoId) {
        $quarto = $q;
        break;
    }
}

if (!$quarto) {
    mostrarErros(['Esse quarto já não está disponível. Escolhe outro.']);
}

// 4. Gravar tudo de uma vez (se algo falhar, nada fica gravado)
try {
    $pdo->beginTransaction();

    // 4.1 Cliente: se o email já existe, usa o mesmo cliente
    $stmt = $pdo->prepare('SELECT customer_id FROM Customers WHERE email = ?');
    $stmt->execute([$email]);
    $cliente = $stmt->fetch();

    if ($cliente) {
        $clienteId = (int) $cliente['customer_id'];
    } else {
        $stmt = $pdo->prepare('
            INSERT INTO Customers (first_name, last_name, birth_date, email)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$nome, $apelido, $nascimento, $email]);
        $clienteId = (int) $pdo->lastInsertId();
    }

    // 4.2 Reserva (Reservation_Status 2 = Confirmed)
    $stmt = $pdo->prepare('
        INSERT INTO Reservations
            (customer_id, reservation_status_id, room_id, hotel_id, reservation_date,
             expected_checkin_date, expected_checkout_date, number_of_guests,
             adults, children, daily_price)
        VALUES (?, 2, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $clienteId,
        $quartoId,
        $pesquisa['hotel_id'],
        $pesquisa['checkin'],
        $pesquisa['checkout'],
        $hospedes,
        $pesquisa['adults'],
        $pesquisa['children'],
        precoDiaria($quarto['room_type_id']),
    ]);
    $reservaId = (int) $pdo->lastInsertId();

    // 4.3 Como cada reserva tem 1 quarto, o reservation_id fica igual ao ID da linha
    $stmt = $pdo->prepare('UPDATE Reservations SET reservation_id = ? WHERE reservation_room_id = ?');
    $stmt->execute([$reservaId, $reservaId]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    mostrarErros(['Não foi possível guardar a reserva. Tenta outra vez.']);
}

// 5. Ir para a página de confirmação
header('Location: confirmacao.php?id=' . $reservaId);
exit;