<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Comprobante();

	if(isset($_POST['comprobante'])){
		
		try {

			$proceso = $_POST['proceso'];
			$id = $_POST['id'];
			$comprobante = trim($_POST['comprobante']);
			$estado = trim($_POST['estado']);

			switch($proceso){

			case 'Registro':
				$funcion->Insertar_Comprobante($comprobante);
			break;

			case 'Edicion':
				$funcion->Editar_Comprobante($id,$comprobante,$estado);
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
	
	

  	

?>
