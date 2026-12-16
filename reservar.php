<?php
require 'config/ligacao.php';

$titulo = 'Reservar';

$hoteis = $pdo->query('SELECT hotel_id, name FROM Hotels ORDER BY name')->fetchAll();

// Se vier de um botão "Reservar aqui", o hotel já fica escolhido
$hotel_escolhido = 0;
if (isset($_GET['hotel_id'])) {
    $hotel_escolhido = (int) $_GET['hotel_id'];
}

$hoje = date('Y-m-d');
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
                <?php foreach ($hoteis as $hotel) { ?>
                    <option value="<?php echo $hotel['hotel_id']; ?>" <?php if ($hotel['hotel_id'] == $hotel_escolhido) { echo 'selected'; } ?>>
                        <?php echo htmlspecialchars($hotel['name']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        
        <div class="linha">
            <div>
                <label for="checkin">Data de entrada</label>
                <input
                    type="date"
                    id="checkin"
                    name="checkin"
                    min="<?php echo $hoje; ?>"
                    value="<?php echo $hoje; ?>"
                    required
                >
            </div>

            <div>
                <label for="checkout">Data de saída</label>
                <input
                    type="date"
                    id="checkout"
                    name="checkout"
                    min="<?php echo $amanha; ?>"
                    value="<?php echo $amanha; ?>"
                    required
                >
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
    const checkin = document.getElementById('checkin');
    const checkout = document.getElementById('checkout');

    function atualizarCheckout() {
        // Checkout tem de ser pelo menos um dia depois do check-in
        let dataMinima = new Date(checkin.value + 'T00:00:00');

        dataMinima.setDate(dataMinima.getDate() + 1);

        const ano = dataMinima.getFullYear();
        const mes = String(dataMinima.getMonth() + 1).padStart(2, '0');
        const dia = String(dataMinima.getDate()).padStart(2, '0');

        const dataFormatada = ano + '-' + mes + '-' + dia;

        checkout.min = dataFormatada;

        // Se o checkout já não for válido, atualizar automaticamente
        if (checkout.value <= checkin.value) {
            checkout.value = dataFormatada;
        }
    }

    checkin.addEventListener('change', atualizarCheckout);

    atualizarCheckout();
</script>


<?php include 'includes/rodape.php'; ?>s