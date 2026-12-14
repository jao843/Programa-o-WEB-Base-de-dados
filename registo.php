<?php
require 'config/ligacao.php';
require 'includes/auth.php';

if (utilizadorLigado()) {
    header('Location: index.php');
    exit;
}

$erros = array();
$nome = trim($_POST['first_name'] ?? '');
$apelido = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefone = trim($_POST['phone'] ?? '');
$nascimento = $_POST['birth_date'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['password_confirm'] ?? '';

    if (!tokenValido()) {
        $erros[] = 'A página expirou. Tenta novamente.';
    }
    if ($nome == '' || strlen($nome) > 100) {
        $erros[] = 'O primeiro nome é obrigatório.';
    }
    if ($apelido == '' || strlen($apelido) > 100) {
        $erros[] = 'O último nome é obrigatório.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $erros[] = 'O email não é válido.';
    }
    if (!preg_match('/^\+?[0-9 ]{9,20}$/', $telefone)) {
        $erros[] = 'O número de telefone não é válido.';
    }
    if (strtotime($nascimento) === false || $nascimento >= date('Y-m-d')) {
        $erros[] = 'A data de nascimento não é válida.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $erros[] = 'A palavra-passe tem de ter entre 8 e 72 caracteres.';
    }
    if ($password !== $confirmar) {
        $erros[] = 'As palavras-passe não são iguais.';
    }

    if (count($erros) == 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM Customers WHERE email = ? AND pass <> \'\'');
        $stmt->execute([$email]);

        if ($stmt->fetchColumn() > 0) {
            $erros[] = 'Já existe uma conta com este email. Usa a página de login.';
        } else {
            // Procura o cliente com este email
            $stmt = $pdo->prepare('SELECT customer_id FROM Customers WHERE email = ? ORDER BY customer_id LIMIT 1');
            $stmt->execute([$email]);
            $id = $stmt->fetchColumn();

            $dados = [$nome, $apelido, $telefone, $nascimento, password_hash($password, PASSWORD_DEFAULT)];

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

            iniciarSessao($id, $nome, 'cliente');
        }
    }
}

$titulo = 'Criar conta';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Criar conta</h2>

    <?php if (count($erros) > 0) { ?>
        <ul class="erros">
            <?php foreach ($erros as $erro) { ?>
                <li><?php echo htmlspecialchars($erro); ?></li>
            <?php } ?>
        </ul>
    <?php } ?>

    <form action="registo.php" method="post" class="formulario">
        <?php echo campoToken(); ?>
        <div class="linha">
            <div>
                <label for="first_name">Primeiro nome</label>
                <input type="text" id="first_name" name="first_name" maxlength="100" value="<?php echo htmlspecialchars($nome); ?>" required>
            </div>
            <div>
                <label for="last_name">Último nome</label>
                <input type="text" id="last_name" name="last_name" maxlength="100" value="<?php echo htmlspecialchars($apelido); ?>" required>
            </div>
        </div>
        <div class="linha">
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div>
                <label for="phone">Número de telefone</label>
                <input type="tel" id="phone" name="phone" maxlength="30" value="<?php echo htmlspecialchars($telefone); ?>" required>
            </div>
        </div>
        <div>
            <label for="birth_date">Data de nascimento</label>
            <input type="date" id="birth_date" name="birth_date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($nascimento); ?>" required>
        </div>
        <div class="linha">
            <div>
                <label for="password">Palavra-passe (mín. 8)</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" required>
            </div>
            <div>
                <label for="password_confirm">Confirmar palavra-passe</label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required>
            </div>
        </div>
        <button type="submit" class="botao">Criar conta</button>
    </form>

    <p class="ligacao-extra">Já tens conta? <a href="login.php">Entrar</a></p>
</section>

<?php include 'includes/rodape.php'; ?>
