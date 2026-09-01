<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Dashboard();

	  $true = isset($_GET['true']) ? $_GET['true'] : '';
		if(!$true==""){
			$funcion->Compras_Anuales();
		}

?>