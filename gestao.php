<?php
require 'config/ligacao.php';
require 'includes/auth.php';

// Verificar se é um empregado
if (!isset($_SESSION['user_id']) || ($_SESSION['perfil'] ?? '') != 'admin') {
    header('Location: login.php');
    exit;
}

// Confirmar que o empregado está ativo
$stmt = $pdo->prepare("
    SELECT employee_id
    FROM Employees
    WHERE employee_id = ? AND active = 1
");
$stmt->execute([$_SESSION['user_id']]);

if (!$stmt->fetch()) {
    exit('Acesso reservado a empregados ativos.');
}

// Trocar o estado de uma reserva
$estados = [1 => 'Confirmed', 2 => 'Cancelled', 3 => 'Completed'];
$erro = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $linha = (int) ($_POST['linha'] ?? 0);
    $novo = (int) ($_POST['estado'] ?? 0);

    if (!tokenValido() || !isset($estados[$novo])) {
        $erro = 'Não foi possível alterar o estado. Tenta novamente.';
    } else {
        // Se estava cancelada, o quarto pode já ter sido reservado por outra pessoa
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM Reservations a
            JOIN Reservations b ON b.room_id = a.room_id
                AND b.reservation_room_id <> a.reservation_room_id
            WHERE a.reservation_room_id = ?
            AND a.reservation_status_id = 2
            AND b.reservation_status_id <> 2
            AND b.expected_checkin_date < a.expected_checkout_date
            AND b.expected_checkout_date > a.expected_checkin_date
        ');
        $stmt->execute([$linha]);

        if ($novo != 2 && $stmt->fetchColumn() > 0) {
            $erro = 'O quarto já tem outra reserva nessas datas.';
        } else {
            $stmt = $pdo->prepare('UPDATE Reservations SET reservation_status_id = ? WHERE reservation_room_id = ?');
            $stmt->execute([$novo, $linha]);

            // Volta à mesma pesquisa
            header('Location: gestao.php?' . http_build_query(['pesquisa' => $_GET['pesquisa'] ?? '']));
            exit;
        }
    }
}

// Pesquisar reservas
$pesquisa = trim($_GET['pesquisa'] ?? '');

$sql = "
    SELECT
        r.reservation_room_id,
        r.reservation_status_id,
        r.reservation_id,
        r.reservation_date,
        r.expected_checkin_date,
        r.expected_checkout_date,
        r.number_of_guests,
        r.daily_price,
        r.notes,
        c.first_name,
        c.last_name,
        c.email,
        h.name AS hotel,
        rm.number AS quarto,
        rs.designation AS estado
    FROM Reservations r
    LEFT JOIN Customers c ON r.customer_id = c.customer_id
    LEFT JOIN Hotels h ON r.hotel_id = h.hotel_id
    LEFT JOIN Rooms rm ON r.room_id = rm.room_id
    LEFT JOIN Reservation_Status rs
        ON r.reservation_status_id = rs.reservation_status_id
";

$parametros = [];

if ($pesquisa != '') {
    $sql .= "
        WHERE
            CAST(r.reservation_id AS CHAR) LIKE ?
            OR c.first_name LIKE ?
            OR c.last_name LIKE ?
            OR c.email LIKE ?
            OR rs.reservation_status_id LIKE ?
            OR h.name LIKE ?
    ";

    $termo = "%$pesquisa%";
    $parametros = [$termo, $termo, $termo, $termo, $termo, $termo];
}

$sql .= " ORDER BY r.reservation_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$reservas = $stmt->fetchAll();

$titulo = 'Painel de Gestão';
include 'includes/cabecalho.php';
?>

<section class="caixa gestao">

    <h1>Painel de Gestão</h1>
    <p>Consulta de todas as reservas dos hotéis.</p>

    <form method="get" action="gestao.php" class="formulario">
        <div>
            <label for="pesquisa">Pesquisar reserva</label>
            <input
                type="text"
                id="pesquisa"
                name="pesquisa"
                placeholder="Número, cliente, email, hotel ou estado"
                value="<?php echo htmlspecialchars($pesquisa); ?>"
            >
        </div>

        <button type="submit" class="botao">Pesquisar</button>
        <a href="gestao.php">Limpar pesquisa</a>
    </form>

    <h2>Todas as reservas</h2>

    <?php if ($erro != '') { ?>
        <p class="erro"><?php echo htmlspecialchars($erro); ?></p>
    <?php } ?>

    <p>Total de reservas: <?php echo count($reservas); ?></p>

    <?php if (count($reservas) == 0) { ?>

        <p>Não existem reservas.</p>

    <?php } else { ?>

        <div class="tabela-responsiva">
            <table class="tabela-reservas">

                <thead>
                    <tr>
                        <th>N.º Reserva</th>
                        <th>Cliente</th>
                        <th>Email</th>
                        <th>Hotel</th>
                        <th>Quarto</th>
                        <th>Notas</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Hóspedes</th>
                        <th>Preço/noite</th>
                        <th>Estado</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($reservas as $reserva) { ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($reserva['reservation_id'] ?? ''); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    ($reserva['first_name'] ?? '') . ' ' .
                                    ($reserva['last_name'] ?? '')
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($reserva['email'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($reserva['hotel'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($reserva['quarto'] ?? ''); ?>
                            </td>

                            <td class="coluna-notas">
                                <?php
                                echo !empty($reserva['notes'])
                                    ? nl2br(htmlspecialchars($reserva['notes']))
                                    : 'Sem notas';
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($reserva['expected_checkin_date'])
                                    ? date('d/m/Y', strtotime($reserva['expected_checkin_date']))
                                    : '-';
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($reserva['expected_checkout_date'])
                                    ? date('d/m/Y', strtotime($reserva['expected_checkout_date']))
                                    : '-';
                                ?>
                            </td>

                            <td>
                                <?php echo (int) $reserva['number_of_guests']; ?>
                            </td>

                            <td>
                                <?php
                                echo $reserva['daily_price'] !== null
                                    ? number_format((float) $reserva['daily_price'], 2, ',', ' ') . ' €'
                                    : '-';
                                ?>
                            </td>

                           <td>
                                <form method="post" action="gestao.php?<?php echo htmlspecialchars(http_build_query(['pesquisa' => $pesquisa])); ?>">
                                    <?php echo campoToken(); ?>
                                    <input type="hidden" name="linha" value="<?php echo (int) $reserva['reservation_room_id']; ?>">

                                    <select name="estado" style="width: auto;">
                                        <?php foreach ($estados as $id => $nome) { ?>
                                            <option value="<?php echo $id; ?>" <?php if ($id == $reserva['reservation_status_id']) { echo 'selected'; } ?>>
                                                <?php echo $nome; ?>
                                            </option>
                                        <?php } ?>
                                    </select>

                                    <button type="submit" class="botao">Guardar</button>
                                </form>
                            </td>
                    
                        </tr>

                    <?php } ?>
                </tbody>

            </table>
        </div>

    <?php } ?>

</section>

<?php include 'includes/rodape.php'; ?>
