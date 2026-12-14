<?php
// Verifica se uma data está no formato AAAA-MM-DD e se existe
function dataValida($data)
{
    $d = DateTime::createFromFormat('Y-m-d', $data);
    return $d && $d->format('Y-m-d') === $data;
}

// Preço por noite de cada tipo de quarto (PROVISÓRIO: a BD não guarda preços)
// 1 = Single, 2 = Double, 3 = Family, 4 = Suite
function precoDiaria($tipoQuartoId)
{
    $precos = [1 => 50.00, 2 => 80.00, 3 => 120.00, 4 => 150.00];
    return $precos[$tipoQuartoId] ?? 80.00;
}

// Formata um valor em euros (ex.: 80,00 €)
function euros($valor)
{
    return number_format($valor, 2, ',', ' ') . ' €';
}

// Mostra uma página com os erros e pára o script
function mostrarErros($erros)
{
    $titulo = 'Erro | Gestão Hoteleira';
    include __DIR__ . '/cabecalho.php';
    echo '<section class="caixa">';
    echo '<h2>Há um problema</h2>';
    echo '<ul class="erros">';
    foreach ($erros as $erro) {
        echo '<li>' . htmlspecialchars($erro) . '</li>';
    }
    echo '</ul>';
    echo '<a href="javascript:history.back()" class="botao">Voltar</a>';
    echo '</section>';
    include __DIR__ . '/rodape.php';
    exit;
}

// Valida hotel, datas e hóspedes (serve para GET e POST)
function validarPesquisa($pdo, $dados)
{
    $erros = [];

    $hotelId  = (int) ($dados['hotel_id'] ?? 0);
    $checkin  = trim($dados['checkin'] ?? '');
    $checkout = trim($dados['checkout'] ?? '');
    $adultos  = (int) ($dados['adults'] ?? 0);
    $criancas = (int) ($dados['children'] ?? 0);

    // O hotel tem de existir na BD
    $stmt = $pdo->prepare('SELECT hotel_id, name FROM Hotels WHERE hotel_id = ?');
    $stmt->execute([$hotelId]);
    $hotel = $stmt->fetch();

    if (!$hotel) {
        $erros[] = 'Escolhe um hotel válido.';
    }

    if (!dataValida($checkin)) {
        $erros[] = 'A data de entrada não é válida.';
    } elseif ($checkin < date('Y-m-d')) {
        $erros[] = 'A data de entrada não pode ser no passado.';
    }

    if (!dataValida($checkout)) {
        $erros[] = 'A data de saída não é válida.';
    } elseif (dataValida($checkin) && $checkout <= $checkin) {
        $erros[] = 'A data de saída tem de ser depois da data de entrada.';
    }

    if ($adultos < 1 || $adultos > 10) {
        $erros[] = 'Indica entre 1 e 10 adultos.';
    }

    if ($criancas < 0 || $criancas > 10) {
        $erros[] = 'Indica entre 0 e 10 crianças.';
    }

    $pesquisa = [
        'hotel_id'   => $hotelId,
        'hotel_nome' => $hotel['name'] ?? '',
        'checkin'    => $checkin,
        'checkout'   => $checkout,
        'adults'     => $adultos,
        'children'   => $criancas,
    ];

    return [$erros, $pesquisa];
}

// Devolve os quartos livres de um hotel para as datas e n.º de hóspedes
function quartosDisponiveis($pdo, $hotelId, $checkin, $checkout, $hospedes)
{
    // Room_Status 3 = Unavailable  |  Reservation_Status 3 = Cancelled
    // Um quarto está ocupado se houver uma reserva que se sobrepõe às datas
    $sql = '
        SELECT r.room_id, r.number, r.floor, r.capacity, r.room_type_id, rt.name AS tipo
        FROM Rooms r
        JOIN Room_Types rt ON rt.room_type_id = r.room_type_id
        WHERE r.hotel_id = :hotel
          AND r.room_status_id <> 3
          AND r.capacity >= :hospedes
          AND r.room_id NOT IN (
              SELECT res.room_id
              FROM Reservations res
              WHERE res.room_id IS NOT NULL
                AND res.reservation_status_id <> 3
                AND res.expected_checkin_date < :checkout
                AND res.expected_checkout_date > :checkin
          )
        ORDER BY r.floor, r.number
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':hotel'    => $hotelId,
        ':hospedes' => $hospedes,
        ':checkout' => $checkout,
        ':checkin'  => $checkin,
    ]);

    return $stmt->fetchAll();
}