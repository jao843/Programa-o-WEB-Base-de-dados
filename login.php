<?php
require 'config/ligacao.php';
require 'includes/auth.php';
require 'includes/verificacao.php';

if (utilizadorLigado()) {
    header('Location: index.php');
    exit;
}

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!tokenValido()) {
        $erro = 'A página expirou. Tenta novamente.';
    } else {
        try {
            // Primeiro vê se é um administrador (Employees), depois um cliente
            $contas = [
                'admin' => "SELECT employee_id AS id, first_name, pass FROM Employees WHERE email = ? AND active = 1",
                'cliente' => "SELECT customer_id AS id, first_name, pass FROM Customers WHERE email = ? AND pass <> ''"
            ];
            $conta = null;

            foreach ($contas as $perfil => $sql) {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$email]);

                foreach ($stmt->fetchAll() as $linha) {
                    if (passwordCorreta($password, $linha['pass'])) {
                        $conta = $linha;
                        $conta['perfil'] = $perfil;
                        break 2;
                    }
                }
            }

            if (!$conta) {
                $erro = 'Email ou palavra-passe incorretos.';
            } else {
                // Encripta a palavra-passe se ainda estiver em texto simples
                if (!password_get_info($conta['pass'])['algo']) {
                    $sql = $conta['perfil'] == 'admin'
                        ? 'UPDATE Employees SET pass = ? WHERE employee_id = ?'
                        : 'UPDATE Customers SET pass = ? WHERE customer_id = ?';
                    $pdo->prepare($sql)->execute([password_hash($password, PASSWORD_DEFAULT), $conta['id']]);
                }

                if (dispositivoConhecido($pdo, $conta['perfil'], $conta['id'])) {
                    iniciarSessao($conta['id'], $conta['first_name'], $conta['perfil']);
                }

                if (enviarCodigo($pdo, $email)) {
                    session_regenerate_id(true);
                    $_SESSION['pendente'] = [
                        'tipo' => 'login',
                        'email' => $email,
                        'perfil' => $conta['perfil'],
                        'id' => $conta['id'],
                        'nome' => $conta['first_name']
                    ];
                    header('Location: verificar.php');
                    exit;
                }

                $erro = 'Não foi possível enviar o código por email.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erro = 'Ocorreu um erro ao entrar. Tenta novamente mais tarde.';
        }
    }
}

$titulo = 'Entrar';
include 'includes/cabecalho.php';
?>

<section class="caixa">
    <h2>Entrar</h2>

    <?php if ($erro != '') { ?>
        <p class="erro" role="alert"><?php echo htmlspecialchars($erro); ?></p>
    <?php } ?>

    <form action="login.php" method="post" class="formulario">
        <?php echo campoToken(); ?>
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($email); ?>" required>
        </div>
        <div>
            <label for="password">Palavra-passe</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="botao">Entrar</button>
    </form>

    <p class="ligacao-extra">Ainda não tens conta? <a href="registo.php">Criar conta</a></p>
</section>

<?php include 'includes/rodape.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>
<body>
    
</body>
</html>
