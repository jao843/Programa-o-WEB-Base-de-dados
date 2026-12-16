<?php
require 'config/ligacao.php';
require 'includes/auth.php';
require 'includes/verificacao.php';

if (utilizadorLigado()) {
    header('Location: index.php');
    exit;
}

// Só chega aqui quem fez o primeiro passo (login ou registo)
if (!isset($_SESSION['pendente'])) {
    header('Location: login.php');
    exit;
}

$pendente = $_SESSION['pendente'];
$email = $pendente['email'];
$erro = '';
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!tokenValido()) {
        $erro = 'A página expirou. Tenta novamente.';
    } elseif (isset($_POST['reenviar'])) {
        if (enviarCodigo($pdo, $email)) {
            $aviso = 'Vê o teu email. Só é enviado um código novo por minuto.';
        } else {
            $erro = 'Não foi possível enviar o código por email.';
        }
    } elseif (!codigoCorreto($pdo, $email, trim($_POST['codigo'] ?? ''))) {
        $erro = 'Código errado ou expirado. Após 5 tentativas tens de pedir um novo.';
    } else {
        $perfil = 'cliente';

        if ($pendente['tipo'] == 'registo') {
            // Procura o cliente com este email (primeiro o que já tem conta)
            $stmt = $pdo->prepare("
                SELECT customer_id FROM Customers WHERE email = ?
                ORDER BY (pass = ''), customer_id LIMIT 1
            ");
            $stmt->execute([$email]);
            $id = $stmt->fetchColumn();

            $dados = [
                $pendente['first_name'], $pendente['last_name'], $pendente['phone'],
                $pendente['birth_date'], $pendente['pass']
            ];

            if ($id) {
                // Já era cliente (ex.: fez uma reserva): passa a ter conta
                $stmt = $pdo->prepare('
                    UPDATE Customers
                    SET first_name = ?, last_name = ?, phone = ?, birth_date = ?, pass = ?
                    WHERE customer_id = ?
                ');
                $stmt->execute(array_merge($dados, [$id]));
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO Customers (first_name, last_name, phone, birth_date, pass, email)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute(array_merge($dados, [$email]));
                $id = $pdo->lastInsertId();
            }
            $nome = $pendente['first_name'];
        } else {
            $perfil = $pendente['perfil'];
            $id = $pendente['id'];
            $nome = $pendente['nome'];
        }

        // Login completo
        session_regenerate_id(true);
        unset($_SESSION['pendente'], $_SESSION['codigo_local'], $_SESSION['token']);
        $_SESSION['user_id'] = (int) $id;
        $_SESSION['perfil'] = $perfil;
        $_SESSION['nome'] = $nome;
        lembrarDispositivo($pdo, $perfil, (int) $id);

        header('Location: index.php');
        exit;
    }
}

$titulo = 'Verificação';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Verificação em dois passos</h2>
    <p>Enviámos um código de 6 dígitos para <strong><?php echo htmlspecialchars($email); ?></strong>.</p>

    <?php if (emModoLocal() && isset($_SESSION['codigo_local'])) { ?>
        <p class="aviso">Modo local (sem envio de email). Código: <strong><?php echo $_SESSION['codigo_local']; ?></strong></p>
    <?php } ?>
    <?php if ($aviso != '') { ?>
        <p class="aviso"><?php echo htmlspecialchars($aviso); ?></p>
    <?php } ?>
    <?php if ($erro != '') { ?>
        <p class="erro" role="alert"><?php echo htmlspecialchars($erro); ?></p>
    <?php } ?>

    <form action="verificar.php" method="post" class="formulario">
        <?php echo campoToken(); ?>
        <div>
            <label for="codigo">Código</label>
            <input type="text" id="codigo" name="codigo" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
        </div>
        <button type="submit" class="botao">Confirmar</button>
    </form>

    <form action="verificar.php" method="post" class="ligacao-extra">
        <?php echo campoToken(); ?>
        <button type="submit" name="reenviar" value="1" class="botao">Reenviar código</button>
    </form>
</section>

<?php include 'includes/rodape.php'; ?>
