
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

// Pesquisar reservas
$pesquisa = trim($_GET['pesquisa'] ?? '');

$sql = "
    SELECT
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
            OR h.name LIKE ?
    ";

    $termo = "%$pesquisa%";
    $parametros = [$termo, $termo, $termo, $termo, $termo];
}

$sql .= " ORDER BY r.reservation_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$reservas = $stmt->fetchAll();

$titulo = 'Painel de Gestão';
include 'includes/cabecalho.php';
?>

<section class="caixa">

    <h1>Painel de Gestão</h1>
    <p>Consulta de todas as reservas dos hotéis.</p>

    <form method="get" action="gestao.php" class="formulario">
        <div>
            <label for="pesquisa">Pesquisar reserva</label>
            <input
                type="text"
                id="pesquisa"
                name="pesquisa"
                placeholder="Número, cliente, email ou hotel"
                value="<?php echo htmlspecialchars($pesquisa); ?>"
            >
        </div>

        <button type="submit" class="botao">Pesquisar</button>
        <a href="gestao.php">Limpar pesquisa</a>
    </form>

    <h2>Todas as reservas</h2>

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
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Hóspedes</th>
                        <th>Preço/noite</th>
                        <th>Estado</th>
                        <th>Notas</th>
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
                                <span class="estado-reserva">
                                    <?php echo htmlspecialchars($reserva['estado'] ?? ''); ?>
                                </span>
                            </td>
                    
                        </tr>

                    <?php } ?>
                </tbody>

            </table>
        </div>

    <?php } ?>

</section>

<?php include 'includes/rodape.php'; ?>
