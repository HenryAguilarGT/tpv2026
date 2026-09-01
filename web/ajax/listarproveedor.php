<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$objProveedor =  new Proveedor();
  $filas = $objProveedor->Listar_Proveedores();
  echo json_encode($filas);
 ?>
