<?php
require 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && tokenValido()) {
    $_SESSION = [];
    session_destroy();
}

header('Location: login.php');
exit;
