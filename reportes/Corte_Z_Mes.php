<?php
	require('ClassTicket.php');
	require_once(__DIR__ . '/../config/autoload.php');

	$objCaja = new Caja();
	if ($objCaja->Caja_Abierta()) {
		http_response_code(409);
		exit('<!doctype html><html lang="es"><meta charset="utf-8"><title>Caja abierta</title>' .
			'<body style="font-family:Arial,sans-serif;text-align:center;padding:3rem">' .
			'<h2>No se puede imprimir el corte Z</h2><p>Debe cerrar la caja antes de imprimir el corte de caja.</p></body></html>');
	}

	try
	{


    $mesEntrada = isset($_GET['mes']) ? trim((string) $_GET['mes']) : date('m/Y');
	$mesObjeto = DateTime::createFromFormat('!m/Y', $mesEntrada);
	if (!$mesObjeto || $mesObjeto->format('m/Y') !== $mesEntrada) {
		throw new InvalidArgumentException('El mes del corte no es valido');
	}
	$mes = $mesObjeto->format('m-Y');
    $ano = substr($mes,3,4);

	$meses = ["Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto",
    "Septiembre","Octubre","Noviembre","Diciembre"];

    $objVenta = new Venta();
    $datos = $objVenta->Imprimir_Ticket_Venta('0');


    if($mes == ""){

    	$detalle = $objVenta->Imprimir_Corte_Z_Mes(date('m-Y'));

    } else {

    	$detalle = $objVenta->Imprimir_Corte_Z_Mes($mes);

    }

    foreach ($datos as $row => $column) {

    	$tipo_comprobante = $column["p_tipo_comprobante"];
    	$empresa = $column["p_empresa"];
    	$propietario = $column["p_propietario"];
    	$direccion = $column["p_direccion"];
    	$nit = $column["p_numero_nit"];
    	$nrc = $column["p_numero_nrc"];
    	$fecha_resolucion = $column["p_fecha_resolucion"];
    	$numero_resolucion = $column["p_numero_resolucion"];
    	$serie = $column["p_serie"];
    	$numero_comprobante = $column["p_numero_comprobante"];
    	$empleado = $column["p_empleado"];
    	$numero_venta = $column["p_numero_venta"];
    	$fecha_venta = $column["p_fecha_venta"];
    	$subtotal = $column["p_subtotal"];
    	$exento = $column["p_exento"];
    	$descuento = $column["p_descuento"];
    	$total = $column["p_total"];
    	$numero_productos = $column["p_numero_productos"];
    }
	$tipo_comprobante = '1'; // El corte no depende del tipo de la ultima venta registrada.

    foreach ($detalle as $row => $column) {

    	$p_desde_impreso = $column["p_desde_impreso"];
    	$p_hasta_impreso = $column["p_hasta_impreso"];
    	$p_venta_gravada = $column["p_venta_gravada"];
    	$p_venta_iva = $column["p_venta_iva"];
    	$p_total_exento = $column["p_total_exento"];
    	$p_total_gravado = $column["p_total_gravado"];
    	$p_total_venta = $column["p_total_venta"];
    }

    

	$pdf = new TICKET('P','mm',[76,297]);
	$pdf->AddPage();

	if($tipo_comprobante == '1')
	{

		$pdf->SetFont('Arial', '', 10);
		$pdf->SetAutoPageBreak(true,1);

		include('../includes/ticketheader.inc.php');

		$pdf->SetFont('Arial', '', 9.2);
		$pdf->Text(2, $get_YH + 1, '------------------------------------------------------------------');

		$get_Y = $pdf->GetY();
		$pdf->SetFont('Arial','B',14);
		$pdf->Text(13,$get_Y + 8,'CORTE Z - MENSUAL');

		$pdf->SetFont('Arial','B',9.5);
		$pdf->Text(16, $get_Y + 14,'ULTIMA VENTA: '.$p_hasta_impreso);

		$pdf->SetFont('Arial','B',10);
		$pdf->Text(33,$get_Y + 20,'MES');

		$pdf->setXY(4,$get_Y + 22);
	    $pdf->SetFont('Arial', '', 10);
	    $pdf->MultiCell(70, 4.2,
	    strtoupper($meses[(int) substr($mes, 0, 2)-1].' del '.$ano), 0,'C',0 ,1);


	    $pdf->SetFont('Arial','B',10);
	    $pdf->Text(17,$get_Y + 31,'VENTAS REGISTRADAS');
		$pdf->SetFont('Arial','B',10);

		$pdf->Text(26,$get_Y + 36,'DESDE : ');
		$pdf->Text(40,$get_Y + 36,' '.$p_desde_impreso);

		$pdf->Text(26,$get_Y + 41,'HASTA : ');
		$pdf->Text(40,$get_Y + 41,' '.$p_hasta_impreso);

		$pdf->Text(18,$get_Y + 48,'DEVOLUCIONES : 0.00');

		$pdf->SetFont('Arial','B',12);
		$pdf->Text(18,$get_Y + 57,'DESGLOCE VENTA');

		$pdf->SetFont('Arial','',10);
		$pdf->Text(13,$get_Y + 66,'VENTA GRAVADA :');
		$pdf->SetFont('Arial','B',10);
		$pdf->Text(50,$get_Y + 66,$p_venta_gravada);
		$pdf->SetFont('Arial','',10);
		$pdf->Text(25,$get_Y + 71.5,'VENTA IVA :');
		$pdf->SetFont('Arial','B',10);
		$pdf->Text(50,$get_Y + 71.5,$p_venta_iva);
		$pdf->SetFont('Arial','',10);
		$pdf->Text(13,$get_Y + 77,'TOTAL GRAVADO :');
		$pdf->SetFont('Arial','B',10);
		$pdf->Text(50,$get_Y + 77,$p_total_gravado);
		$pdf->SetFont('Arial','',10);
		$pdf->Text(18,$get_Y + 84,'TOTAL EXENTO :');
		$pdf->SetFont('Arial','B',10);
		$pdf->Text(50,$get_Y + 84,$p_total_exento);
		$pdf->SetFont('Arial','',10);
		$pdf->Text(2, $get_Y + 87, '-------------------------------------------------------------');
		$pdf->Text(20,$get_Y + 91,'TOTAL VENTA :');
		$pdf->SetFont('Arial','B',10);
		$pdf->Text(50,$get_Y + 91,$p_total_venta);

		$pdf->IncludeJS("print('true');");



    } else {

		$pdf->SetFont('Arial', '', 10);
		$pdf->Text(7, 58, '* EL COMPROBANTE DE VENTA*');
		$pdf->Text(20, 65, '* NO ES TICKET*');
	}


	$pdf->Output('I','Corte_Z_'.strtoupper($meses[(int) substr($mes, 0, 2)-1].' del '.$ano).'.pdf',true);
	} catch (Throwable $e) {
		http_response_code(500);
		exit('ERROR AL IMPRIMIR EL CORTE Z MENSUAL');

	}








 ?>
