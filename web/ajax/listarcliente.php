<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$objCliente =  new Cliente();
  $filas = $objCliente->Listar_Clientes();
  echo json_encode($filas);
 ?>
