<?php
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';
require_once __DIR__ . '/../config/email.php';

// No teu PC, sem palavra-passe de email, o código aparece no ecrã
function emModoLocal()
{
    return SMTP_PASSWORD === '' && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']);
}

function enviarCodigo($pdo, $email)
{
    // No máximo um código novo por minuto
    $stmt = $pdo->prepare('SELECT sent_at FROM Login_Codes WHERE email = ?');
    $stmt->execute([$email]);
    $enviado = $stmt->fetchColumn();

    if (!emModoLocal() && $enviado && $enviado > time() - 60) {
        return true;
    }

    $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Guarda o código encriptado, válido durante 10 minutos
    $stmt = $pdo->prepare('REPLACE INTO Login_Codes (email, code_hash, expires_at, sent_at, attempts) VALUES (?, ?, ?, ?, 0)');
    $stmt->execute([$email, password_hash($codigo, PASSWORD_DEFAULT), time() + 600, time()]);

    if (emModoLocal()) {
        $_SESSION['codigo_local'] = $codigo;
        return true;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = EMAIL_REMETENTE;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(EMAIL_REMETENTE, 'Gestão Hoteleira');
        $mail->addAddress($email);
        $mail->Subject = 'O teu código de verificação';
        $mail->Body = "O teu código é: $codigo\nÉ válido durante 10 minutos.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($e->getMessage());
        $pdo->prepare('DELETE FROM Login_Codes WHERE email = ?')->execute([$email]);
        return false;
    }
}

function codigoCorreto($pdo, $email, $codigo)
{
    // Conta a tentativa (máximo 5 por código)
    $stmt = $pdo->prepare('UPDATE Login_Codes SET attempts = attempts + 1 WHERE email = ? AND attempts < 5 AND expires_at > ?');
    $stmt->execute([$email, time()]);

    if ($stmt->rowCount() == 0) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT code_hash FROM Login_Codes WHERE email = ?');
    $stmt->execute([$email]);

    if (!password_verify($codigo, $stmt->fetchColumn())) {
        return false;
    }

    // Cada código só serve uma vez
    $pdo->prepare('DELETE FROM Login_Codes WHERE email = ?')->execute([$email]);
    return true;
}

// Assinatura do cookie: impede que seja falsificado e muda com a palavra-passe
function assinaturaDispositivo($pdo, $perfil, $id, $expira)
{
    $sql = $perfil == 'admin'
        ? 'SELECT pass FROM Employees WHERE employee_id = ?'
        : 'SELECT pass FROM Customers WHERE customer_id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    return hash_hmac('sha256', "$perfil|$id|$expira", (string) $stmt->fetchColumn());
}

function lembrarDispositivo($pdo, $perfil, $id)
{
    $expira = time() + 30 * 24 * 60 * 60; // 30 dias
    $valor = $expira . '.' . assinaturaDispositivo($pdo, $perfil, $id, $expira);

    setcookie("dispositivo_{$perfil}_{$id}", $valor, [
        'expires' => $expira,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
}

function dispositivoConhecido($pdo, $perfil, $id)
{
    $cookie = $_COOKIE["dispositivo_{$perfil}_{$id}"] ?? '';

    if (!is_string($cookie)) {
        return false;
    }

    $partes = explode('.', $cookie);

    if (count($partes) != 2 || (int) $partes[0] < time()) {
        return false;
    }

    return hash_equals(assinaturaDispositivo($pdo, $perfil, $id, (int) $partes[0]), $partes[1]);
}