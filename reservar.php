<?php
require 'config/ligacao.php';

$titulo = 'Reservar | Gestão Hoteleira';

$hoteis = $pdo->query('SELECT hotel_id, name FROM Hotels ORDER BY name')->fetchAll();

// Se vier de um cartão "Reservar aqui", o hotel já fica escolhido
$hotelEscolhido = (int) ($_GET['hotel_id'] ?? 0);

$hoje   = date('Y-m-d');
$amanha = date('Y-m-d', strtotime('+1 day'));

include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Fazer reserva</h2>

    <form action="quartos.php" method="get" class="formulario">
        <div>
            <label for="hotel_id">Hotel</label>
            <select id="hotel_id" name="hotel_id" required>
                <option value="">Escolhe um hotel</option>
                <?php foreach ($hoteis as $hotel): ?>
                    <option value="<?= (int) $hotel['hotel_id'] ?>" <?= $hotel['hotel_id'] == $hotelEscolhido ? 'selected' : '' ?>>
                        <?= htmlspecialchars($hotel['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="linha">
            <div>
                <label for="checkin">Data de entrada</label>
                <input type="date" id="checkin" name="checkin" min="<?= $hoje ?>" value="<?= $hoje ?>" required>
            </div>
            <div>
                <label for="checkout">Data de saída</label>
                <input type="date" id="checkout" name="checkout" min="<?= $amanha ?>" value="<?= $amanha ?>" required>
            </div>
        </div>

        <div class="linha">
            <div>
                <label for="adults">Adultos</label>
                <input type="number" id="adults" name="adults" min="1" max="10" value="1" required>
            </div>
            <div>
                <label for="children">Crianças</label>
                <input type="number" id="children" name="children" min="0" max="10" value="0" required>
            </div>
        </div>

        <button type="submit" class="botao">Ver quartos disponíveis</button>
    </form>
</section>

<script>
    // A data de saída tem de ser sempre pelo menos 1 dia depois da entrada
    const entrada = document.getElementById('checkin');
    const saida = document.getElementById('checkout');

    entrada.addEventListener('change', function () {
        const dia = new Date(entrada.value);
        dia.setDate(dia.getDate() + 1);
        const minimo = dia.toISOString().slice(0, 10);
        saida.min = minimo;
        if (saida.value < minimo) {
            saida.value = minimo;
        }
    });
</script>

<?php include 'includes/rodape.php'; ?>