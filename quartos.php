<?php
require 'config/ligacao.php';
require 'includes/funcoes.php';

// 1. Validar o que veio do formulário
[$erros, $pesquisa] = validarPesquisa($pdo, $_GET);

if ($erros) {
    mostrarErros($erros);
}

// 2. Procurar quartos livres
$hospedes = $pesquisa['adults'] + $pesquisa['children'];

$quartos = quartosDisponiveis(
    $pdo,
    $pesquisa['hotel_id'],
    $pesquisa['checkin'],
    $pesquisa['checkout'],
    $hospedes
);

// 3. Número de noites
$noites = (new DateTime($pesquisa['checkin']))->diff(new DateTime($pesquisa['checkout']))->days;

$titulo = 'Quartos disponíveis | Gestão Hoteleira';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Quartos disponíveis</h2>

    <div class="resumo">
        <p><strong>Hotel:</strong> <?= htmlspecialchars($pesquisa['hotel_nome']) ?></p>
        <p>
            <strong>Entrada:</strong> <?= date('d/m/Y', strtotime($pesquisa['checkin'])) ?> ·
            <strong>Saída:</strong> <?= date('d/m/Y', strtotime($pesquisa['checkout'])) ?> ·
            <strong>Noites:</strong> <?= $noites ?>
        </p>
        <p><strong>Hóspedes:</strong> <?= $pesquisa['adults'] ?> adulto(s), <?= $pesquisa['children'] ?> criança(s)</p>
    </div>

    <?php if (count($quartos) === 0): ?>
        <p class="aviso">Não há quartos disponíveis para estas datas e número de hóspedes.</p>
        <a href="reservar.php?hotel_id=<?= $pesquisa['hotel_id'] ?>" class="botao">Mudar pesquisa</a>
    <?php else: ?>
        <form action="processar_reserva.php" method="post" class="formulario">
            <!-- Dados da pesquisa (escondidos) -->
            <input type="hidden" name="hotel_id" value="<?= $pesquisa['hotel_id'] ?>">
            <input type="hidden" name="checkin" value="<?= htmlspecialchars($pesquisa['checkin']) ?>">
            <input type="hidden" name="checkout" value="<?= htmlspecialchars($pesquisa['checkout']) ?>">
            <input type="hidden" name="adults" value="<?= $pesquisa['adults'] ?>">
            <input type="hidden" name="children" value="<?= $pesquisa['children'] ?>">

            <h3>Escolhe o quarto</h3>
            <div class="lista-quartos">
                <?php foreach ($quartos as $i => $quarto): ?>
                    <?php $preco = precoDiaria($quarto['room_type_id']); ?>
                    <label class="opcao-quarto">
                        <input type="radio" name="room_id" value="<?= (int) $quarto['room_id'] ?>" <?= $i === 0 ? 'checked' : '' ?> required>
                        <span>
                            <strong>Quarto <?= htmlspecialchars($quarto['number']) ?></strong>
                            · Piso <?= (int) $quarto['floor'] ?>
                            · <?= htmlspecialchars($quarto['tipo']) ?>
                            · até <?= (int) $quarto['capacity'] ?> pessoa(s)<br>
                            <?= euros($preco) ?> / noite · <strong>Total: <?= euros($preco * $noites) ?></strong>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <h3>Os teus dados</h3>
            <div class="linha">
                <div>
                    <label for="first_name">Nome</label>
                    <input type="text" id="first_name" name="first_name" maxlength="100" required>
                </div>
                <div>
                    <label for="last_name">Apelido</label>
                    <input type="text" id="last_name" name="last_name" maxlength="100" required>
                </div>
            </div>

            <div class="linha">
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="150" required>
                </div>
                <div>
                    <label for="birth_date">Data de nascimento</label>
                    <input type="date" id="birth_date" name="birth_date" max="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <button type="submit" class="botao">Confirmar reserva</button>
        </form>
    <?php endif; ?>
</section>

<?php include 'includes/rodape.php'; ?>