<?php

declare(strict_types=1);

session_start();

require_once('config/app.conf.php');
require_once(__DIR__ . '/config/autoload.php');

date_default_timezone_set('America/El_Salvador');

$Login = new Login();

# Si NO EXISTE SESION LO MANDO A LOGIN
if (!isset($_SESSION['user_id'])) {
    $view = DEFAULT_VIEW;
} elseif (!empty($_GET['View'])) {
    $view = $_GET['View'];
    $usuario = $_SESSION['user_name'];
    $tipo_usuario = $_SESSION['user_tipo'];
    $nombre_empleado = $_SESSION['user_empleado'];
} else {
    $view = 'Inicio';
    $usuario = $_SESSION['user_name'];
    $tipo_usuario = $_SESSION['user_tipo'];
    $nombre_empleado = $_SESSION['user_empleado'];
}

if (empty($conf[$view])) {
    $view = 'error_404';
}

if (empty($conf[$view]['layout'])) {
    $conf[$view]['layout'] = DEFAULT_LAYOUT;
}

$pathLayout = PATH_LAYOUT . '/' . $conf[$view]['layout'];
$pathView = PATH_VIEW . '/' . $conf[$view]['file'];

require_once($pathLayout);
