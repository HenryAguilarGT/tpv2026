<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	 $funcion = new Producto();

	 $keyword = trim($_REQUEST['term']);


	 $funcion->Autocomplete_Producto($keyword);
	  

?>