<?php

// Sessão e login
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true
    ]);
}

function utilizadorLigado()
{
    return isset($_SESSION['user_id']);
}

function eAdmin($pdo)
{
    if (!utilizadorLigado() || ($_SESSION['perfil'] ?? '') != 'admin') {
        return false;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Employees WHERE employee_id = ? AND active = 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn() > 0;
}

// Chamar no topo das páginas que precisam de login
function exigirLogin()
{
    if (!utilizadorLigado()) {
        header('Location: login.php');
        exit;
    }
}

// Compara a palavra-passe com a guardada na coluna "pass".
// Aceita as antigas em texto simples (do SQL) e as novas, encriptadas.
function passwordCorreta($password, $guardada)
{
    if (password_get_info($guardada)['algo']) {
        return password_verify($password, $guardada);
    }
    $guardada = rtrim($guardada, "\r\n");
    return $guardada !== '' && hash_equals($guardada, $password);
}

// Proteção dos formulários (CSRF)
function campoToken()
{
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

function tokenValido()
{
    return !empty($_SESSION['token'])
        && is_string($_POST['token'] ?? null)
        && hash_equals($_SESSION['token'], $_POST['token']);
}

// Liga o utilizador (depois do login ou do registo) e vai para o index
function iniciarSessao($id, $nome, $perfil)
{
    session_regenerate_id(true);
    unset($_SESSION['token']);
    $_SESSION['user_id'] = (int) $id;
    $_SESSION['nome'] = $nome;
    $_SESSION['perfil'] = $perfil;
    header('Location: index.php');
    exit;
}
