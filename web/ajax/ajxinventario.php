<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Inventario();

	if(isset($_POST['proceso'])){
		
		try {

			$proceso = $_POST['proceso'];


			switch($proceso){

			case 'Validar':
				$funcion->Validar_Inventario();
			break;


			case 'Abrir':
				$funcion->Abrir_Inventario();
			break;

			case 'Cerrar':
				$funcion->Cerrar_Inventario();
			break;
			
			default:
				$data = "Error";
 	   		 	echo json_encode($data);
			break;
		}
			
		} catch (Exception $e) {
			
			$data = "Error";
 	   		echo json_encode($data);
		}

	}