<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../../config/autoload.php');

$funcion = new Login();

// Logout
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    $_SESSION = [];
    session_destroy();

    echo "<script>window.location.href = '../../?View=Login'</script>";
    exit;
}

if (isset($_POST['usuario'], $_POST['password'], $_POST['proceso'])) {
    try {
        $proceso = trim($_POST['proceso']);
        $usuario = trim($_POST['usuario']);
        $password = trim($_POST['password']);

        switch ($proceso) {
            case 'login':
                $funcion->Login_Usuario($usuario, base64_decode($password));
                break;
        }
    } catch (Exception $e) {
        $data = 'Fake';
        echo json_encode($data);
    }
}