<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Presentacion();

	if(isset($_POST['presentacion'])){
		
		try {

			$proceso = $_POST['proceso'];
			$id = $_POST['id'];
			$presentacion = trim($_POST['presentacion']);
			$siglas = trim($_POST['sigla']);
			$estado = trim($_POST['estado']);

			switch($proceso){

			case 'Registro':
				$funcion->Insertar_Presentacion($presentacion,$siglas);
			break;

			case 'Edicion':
				$funcion->Editar_Presentacion($id,$presentacion,$siglas,$estado);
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
