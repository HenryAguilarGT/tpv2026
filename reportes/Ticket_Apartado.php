<?php
	require('ClassTicket.php');
	$idapartado =  base64_decode(isset($_GET['num']) ? $_GET['num'] : '');
	try
	{

	require_once(__DIR__ . '/../config/autoload.php');



    $objApartado = new Apartado();

    if($idapartado == ""){
    	$detalle = $objApartado->Imprimir_Ticket_DetalleApartado('0');
    	$datos = $objApartado->Imprimir_Ticket_Apartado('0');
    } else {
    	$detalle = $objApartado->Imprimir_Ticket_DetalleApartado($idapartado);
    	$datos = $objApartado->Imprimir_Ticket_Apartado($idapartado);
    }

    foreach ($datos as $row => $column) {


    	$empresa = $column["p_empresa"];
    	$propietario = $column["p_propietario"];
    	$direccion = $column["p_direccion"];
    	$nit = $column["p_numero_nit"];
    	$nrc = $column["p_numero_nrc"];
    	$fecha_resolucion = $column["p_fecha_resolucion"];
    	$numero_resolucion = $column["p_numero_resolucion"];
    	$serie = $column["p_serie"];
    	$empleado = $column["p_empleado"];
    	$numero_apartado = $column["p_numero_apartado"];
    	$fecha_apartado = $column["p_fecha_apartado"];
    	$subtotal = $column["p_subtotal"];
    	$exento = $column["p_exento"];
    	$descuento = $column["p_descuento"];
    	$total = $column["p_total"];
    	$numero_productos = $column["p_numero_productos"];
			$restante_pagar = $column["p_restante_pagar"];
      $abonado_apartado = $column["p_abonado_apartado"];
			$fecha_limite_retiro = $column["p_fecha_limite_retiro"];
			$moneda = $column["p_moneda"];
			$estado = $column["p_estado"];
			$diferencia = $column["p_diferencia_fechas"];
    }

    


		$fecha_limite_retiro = DateTime::createFromFormat('Y-m-d H:i:s', $fecha_limite_retiro)->format('d/m/Y H:i:s');


	$pdf = new TICKET('P','mm',[76,297]);
	$pdf->AddPage();


		$pdf->SetFont('Arial', '', 12);
		$pdf->SetAutoPageBreak(true,1);

		include('../includes/ticketheader.inc.php');

		$pdf->SetFont('Arial', '', 9.2);
		$pdf->Text(2, $get_YH + 2, '------------------------------------------------------------------');
		$pdf->SetFont('Arial', 'B', 8.5);
		$pdf->Text(4, $get_YH  + 5, 'No. Apartado: '.$numero_apartado);
		$pdf->Text(55, $get_YH + 5, 'Caja No.: 1');
		$pdf->Text(4, $get_YH + 10, 'Fecha Apartado: '.$fecha_apartado);
		$pdf->Text(4, $get_YH  + 15, 'Cajero : '.substr($empleado, 0,5));
		$pdf->SetFont('Arial', '', 9.2);
		$pdf->Text(2, $get_YH + 18, '------------------------------------------------------------------');

		$pdf->SetXY(2,$get_YH + 19);
		$pdf->SetFillColor(255,255,255);
		$pdf->SetFont('Arial','B',8.5);
		$pdf->Cell(13,4,'Cantid',0,0,'L',1);
		$pdf->Cell(28,4,'Descripcion',0,0,'L',1);
		$pdf->Cell(16,4,'Precio',0,0,'L',1);
		$pdf->Cell(12,4,'Total',0,0,'L',1);
		$pdf->SetFont('Arial','',8.5);
		$pdf->Text(2, $get_YH + 24, '-----------------------------------------------------------------------');
		$pdf->Ln(6);
		$item = 0;
		while($row = $detalle->fetch(PDO::FETCH_ASSOC)) {
		 $item = $item + 1;
			$pdf->setX(1.1);
			$pdf->Cell(13,4,$row['cantidad'],0,0,'L');
			$pdf->Cell(28,4,$row['descripcion'],0,0,'L',1);
			$pdf->Cell(16,4,$row['precio_unitario'],0,0,'L',1);
			$pdf->Cell(8,4,$row['importe'],0,0,'L',1);
			$pdf->Ln(4.5);
			$get_Y = $pdf->GetY();
		}
		$pdf->Text(2, $get_Y+1, '-----------------------------------------------------------------------');
		$pdf->SetFont('Arial','B',8.5);
		$pdf->Text(4,$get_Y + 5,'G = GRAVADO');
		$pdf->Text(30,$get_Y + 5,'E = EXENTO');

		$pdf->Text(4,$get_Y + 10,'SUBTOTAL :');
		$pdf->Text(57,$get_Y + 10,$subtotal);
		$pdf->Text(4,$get_Y + 15,'EXENTO :');
		$pdf->Text(57,$get_Y + 15,$exento);
		$pdf->Text(4,$get_Y + 20,'GRAVADO :');
		$pdf->Text(57,$get_Y + 20,$subtotal);
		$pdf->Text(4,$get_Y + 25,'DESCUENTO :');
		$pdf->Text(56,$get_Y + 25,'-'.$descuento);
		$pdf->Text(4,$get_Y + 30,'TOTAL A PAGAR :');
		$pdf->SetFont('Arial','B',8.5);
		$pdf->Text(57,$get_Y + 30,$total);

		$pdf->Text(2, $get_Y+33, '-----------------------------------------------------------------------');
		$pdf->Text(4,$get_Y + 36,'Numero de Productos :');
		$pdf->Text(57,$get_Y + 36,$numero_productos);


		$pdf->Text(24,$get_Y + 40,'Abonado :');
		$pdf->Text(57,$get_Y + 40,$abonado_apartado);
		$pdf->Text(24,$get_Y + 44,'Restante :');
		$pdf->Text(57,$get_Y + 44,$restante_pagar);


		$pdf->Text(2, $get_Y+47, '-----------------------------------------------------------------------');
		$pdf->SetFont('Arial','BI',8.5);
		$pdf->Text(3, $get_Y+52, 'Precios en : '.$moneda);

		$pdf->SetFont('Arial','B',8.5);
		$pdf->Text(19, $get_Y+62, 'GRACIAS POR SU COMPRA');
		$pdf->SetFont('Arial','BI',8.5);
		$pdf->setXY(6,$get_Y + 65);
    $pdf->MultiCell(65, 4.2, iconv('UTF-8', 'Windows-1252//TRANSLIT', '* Recuerde que tiene un total de: '.$diferencia.' dias (hasta el '.$fecha_limite_retiro.'),
		para poder saldar su apartado. De caso contrario este quedara anulado y el producto puede agotarse en existencias *',
		), 0,'C',0 ,1);
		$pdf->SetFillColor(0,0,0);
		$pdf->SetFont('Arial','B',8.5);
		$pdf->setX(11);
		$pdf->Code39(4,$get_Y+89,$numero_apartado,1,5);
		$pdf->SetFont('Arial','',8.5);
		$pdf->Text(28, $get_Y+99, '*'.$numero_apartado.'*');


		//$pdf->IncludeJS("print('true');");





	$pdf->Output('','TicketApartado_'.$numero_apartado.'.pdf',true);
	} catch (Throwable $e) {
		error_log('Error al imprimir ticket de apartado: '.$e->getMessage());
		if (!headers_sent()) {
			http_response_code(500);
			header('Content-Type: text/plain; charset=UTF-8');
		}
		echo 'No se pudo generar el ticket de apartado.';
	}








 ?>
