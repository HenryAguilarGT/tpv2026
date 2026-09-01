<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Marca();

	if(isset($_POST['marca'])){
		
		try {

			$proceso = $_POST['proceso'];
			$id = $_POST['id'];
			$marca = trim($_POST['marca']);
			$estado = trim($_POST['estado']);

			switch($proceso){

			case 'Registro':
				$funcion->Insertar_Marca($marca);
			break;

			case 'Edicion':
				$funcion->Editar_Marca($id,$marca,$estado);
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
