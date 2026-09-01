<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Categoria();

	if(isset($_POST['categoria'])){
		
		try {

			$proceso = $_POST['proceso'];
			$id = $_POST['id'];
			$categoria = trim($_POST['categoria']);
			$estado = trim($_POST['estado']);

			switch($proceso){

			case 'Registro':
				$funcion->Insertar_Categoria($categoria);
			break;

			case 'Edicion':
				$funcion->Editar_Categoria($id,$categoria,$estado);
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
