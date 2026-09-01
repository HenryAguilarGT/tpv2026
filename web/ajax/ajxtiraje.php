<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$funcion = new Tiraje();

	if(isset($_POST['fecha_resolucion']) && isset($_POST['numero_resolucion']) && isset($_POST['serie'])){
		
		try {


			$proceso = $_POST['proceso'];
			$id = $_POST['id'];
			$fecha_resolucion = trim($_POST['fecha_resolucion']);
			$numero_resolucion = trim($_POST['numero_resolucion']);
			$serie = trim($_POST['serie']);
			$desde = trim($_POST['desde']);
			$hasta = trim($_POST['hasta']);
			$disponibles = trim($_POST['disponibles']);
			$idcomprobante = trim($_POST['idcomprobante']);

			$fecha_resolucion = DateTime::createFromFormat('d/m/Y H:i:s', $fecha_resolucion)->format('Y-m-d H:i:s');

			switch($proceso){

			case 'Registro':
				$funcion->Insertar_Tiraje($fecha_resolucion,$numero_resolucion,$serie,$desde,$hasta,$disponibles,$idcomprobante);
			break;

			case 'Edicion':
				$funcion->Editar_Tiraje($id,$fecha_resolucion,$numero_resolucion,$serie,$desde,$hasta,$disponibles,$idcomprobante);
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
