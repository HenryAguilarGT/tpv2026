<?php

require('ClassTicket.php');
require_once(__DIR__ . '/../config/autoload.php');

$ventaParametro = isset($_GET['venta']) ? trim((string) $_GET['venta']) : '';
$ventaDecodificada = base64_decode($ventaParametro, true);
$idventa = ($ventaDecodificada !== false && ctype_digit($ventaDecodificada))
    ? $ventaDecodificada
    : (ctype_digit($ventaParametro) ? $ventaParametro : '');

try {
    $objVenta = new Venta();
    $detalle = $objVenta->Imprimir_Factura_DetalleVenta($idventa === '' ? '0' : $idventa);
    $datos = $objVenta->Imprimir_Ticket_Venta($idventa === '' ? '0' : $idventa);
    if (!$datos) {
        throw new RuntimeException('No se encontraron datos de la factura');
    }

    foreach ($datos as $column) {
        $empresa = (string) ($column['p_empresa'] ?? '');
        $propietario = (string) ($column['p_propietario'] ?? '');
        $direccion = (string) ($column['p_direccion'] ?? '');
        $nrc = (string) ($column['p_numero_nit'] ?? '');
        $numero_comprobante = (string) ($column['p_numero_comprobante'] ?? '');
        $empleado = (string) ($column['p_empleado'] ?? '');
        $numero_venta = (string) ($column['p_numero_venta'] ?? '');
        $fecha_venta = (string) ($column['p_fecha_venta'] ?? '');
        $sumas = (string) ($column['p_sumas'] ?? '0.00');
        $iva = (string) ($column['p_iva'] ?? '0.00');
        $subtotal = (string) ($column['p_subtotal'] ?? '0.00');
        $exento = (string) ($column['p_exento'] ?? '0.00');
        $retenido = (string) ($column['p_retenido'] ?? '0.00');
        $descuento = (string) ($column['p_descuento'] ?? '0.00');
        $total = (string) ($column['p_total'] ?? '0.00');
        $numero_productos = (string) ($column['p_numero_productos'] ?? '0.00');
        $tipo_pago = (string) ($column['p_tipo_pago'] ?? '');
        $efectivo = (string) ($column['p_pago_efectivo'] ?? '0.00');
        $pago_tarjeta = (string) ($column['p_pago_tarjeta'] ?? '0.00');
        $numero_tarjeta = (string) ($column['p_numero_tarjeta'] ?? '');
        $cambio = (string) ($column['p_cambio'] ?? '0.00');
        $moneda = (string) ($column['p_moneda'] ?? '');
        $estado = (string) ($column['p_estado'] ?? '');
        $nombre_cliente = (string) ($column['p_nombre_cliente'] ?? '');
        $direccion_cliente = (string) ($column['p_direccion_cliente'] ?? '');
        $telefono_cliente = (string) ($column['p_telefono_cliente'] ?? '');
        $numero_cedula_c = (string) ($column['p_cedula_cliente'] ?? '');
        $sonletras = (string) ($column['p_sonletras'] ?? '');
    }

    $felDocumento = null;
    if ($idventa !== '') {
        $felDb = Conexion::Conectar();
        $felStmt = $felDb->prepare(
            "SELECT uuid, serie, numero FROM fel_documento
              WHERE idventa = :idventa AND estado = 'CERTIFICADO'
                AND tipo_documento = 'FACT' LIMIT 1"
        );
        $felStmt->execute([':idventa' => $idventa]);
        $felDocumento = $felStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $numero_tarjeta = $numero_tarjeta === '' ? ''
        : substr($numero_tarjeta, 0, 4) . '-XXXX-XXXX-' . substr($numero_tarjeta, 12, 4);

    // Mismo papel que TicketV.php: rollo termico vertical de 76 mm.
    $pdf = new TICKET('P', 'mm', [76, 297]);
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 1);
    $pdf->SetFont('Arial', '', 12);
    include('../includes/ticketheader.inc.php');

    $pdf->SetFont('Arial', '', 9.2);
    $pdf->Text(2, $get_YH + 2, '------------------------------------------------------------------');
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Text(4, $get_YH + 5, 'Transc : ' . $numero_venta);
    $pdf->Text(55, $get_YH + 5, 'Caja No.: 1');
    $pdf->Text(4, $get_YH + 10, 'Fecha : ' . $fecha_venta);
    $pdf->Text(4, $get_YH + 15, 'No. Factura : ' . $numero_comprobante);
    $pdf->Text(43, $get_YH + 15, 'Cajero : ' . substr($empleado, 0, 5));
    $pdf->Text(4, $get_YH + 20, 'Cliente : ' . substr($nombre_cliente, 0, 31));
    $pdf->Text(4, $get_YH + 25, 'NIT : ' . $numero_cedula_c);
    $pdf->Text(40, $get_YH + 25, 'Tel : ' . $telefono_cliente);

    $metaY = $get_YH + 29;
    if ($direccion_cliente !== '') {
        $pdf->SetXY(4, $metaY);
        $pdf->SetFont('Arial', '', 7.5);
        $pdf->MultiCell(69, 3.5, 'Direccion : ' . $direccion_cliente, 0, 'L');
        $metaY = $pdf->GetY() + 1;
    }
    if ($felDocumento) {
        $pdf->SetXY(4, $metaY);
        $pdf->SetFont('Arial', 'B', 6.7);
        $pdf->MultiCell(69, 3.3, 'FEL SERIE: ' . $felDocumento['serie'] . '  NUMERO: ' . $felDocumento['numero'], 0, 'L');
        $pdf->SetX(4);
        $pdf->SetFont('Arial', '', 6.2);
        $pdf->MultiCell(69, 3.3, 'UUID: ' . $felDocumento['uuid'], 0, 'L');
        $metaY = $pdf->GetY() + 1;
    }

    $pdf->SetFont('Arial', '', 9.2);
    $pdf->Text(2, $metaY, '------------------------------------------------------------------');
    $pdf->SetXY(2, $metaY + 1);
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(13, 4, 'Cantid', 0, 0, 'L');
    $pdf->Cell(28, 4, 'Descripcion', 0, 0, 'L');
    $pdf->Cell(16, 4, 'Precio', 0, 0, 'L');
    $pdf->Cell(12, 4, 'Total', 0, 0, 'L');
    $pdf->SetFont('Arial', '', 9.2);
    $pdf->Text(2, $metaY + 6, '-----------------------------------------------------------------------');
    $pdf->SetY($metaY + 8);

    if ($detalle instanceof PDOStatement) {
        while ($row = $detalle->fetch(PDO::FETCH_ASSOC)) {
            $pdf->SetX(1.1);
            $pdf->SetFont('Arial', '', 8.2);
            $pdf->Cell(13, 4, (string) ($row['cantidad'] ?? ''), 0, 0, 'L');
            $pdf->Cell(28, 4, substr((string) ($row['nombre_producto'] ?? ''), 0, 19), 0, 0, 'L');
            $pdf->Cell(16, 4, (string) ($row['precio_unitario'] ?? ''), 0, 0, 'L');
            $pdf->Cell(12, 4, (string) ($row['importe'] ?? ''), 0, 0, 'L');
            $pdf->Ln(4.5);
        }
    }

    $get_Y = $pdf->GetY();
    $pdf->SetFont('Arial', '', 9.2);
    $pdf->Text(2, $get_Y + 1, '-----------------------------------------------------------------------');
    $pdf->SetFont('Arial', 'B', 8.5);
    $totales = [
        ['SUMAS :', $sumas], ['IVA :', $iva], ['SUBTOTAL :', $subtotal],
        ['RETENCION :', $retenido], ['TOTAL EXENTO :', $exento],
        ['DESCUENTO :', '-' . $descuento], ['TOTAL A PAGAR :', $total],
    ];
    $totalY = $get_Y + 6;
    foreach ($totales as [$etiqueta, $monto]) {
        $pdf->Text(4, $totalY, $etiqueta);
        $pdf->Text(57, $totalY, $monto);
        $totalY += 5;
    }
    $pdf->Text(2, $totalY - 2, '-----------------------------------------------------------------------');
    $pdf->Text(4, $totalY + 2, 'Numero de Productos :');
    $pdf->Text(57, $totalY + 2, $numero_productos);

    $pagoY = $totalY + 6;
    if ($tipo_pago === 'EFECTIVO') {
        $pdf->Text(24, $pagoY, 'Efectivo :');
        $pdf->Text(57, $pagoY, $efectivo);
        $pdf->Text(24, $pagoY + 4, 'Cambio :');
        $pdf->Text(57, $pagoY + 4, $cambio);
        $pagoY += 8;
    } elseif ($tipo_pago === 'TARJETA') {
        $pdf->Text(4, $pagoY, 'No. Tarjeta : ' . $numero_tarjeta);
        $pdf->Text(24, $pagoY + 4, 'Debitado :');
        $pdf->Text(57, $pagoY + 4, $total);
        $pagoY += 8;
    } elseif ($tipo_pago === 'EFECTIVO Y TARJETA') {
        $pdf->Text(4, $pagoY, 'Efectivo : ' . $efectivo);
        $pdf->Text(4, $pagoY + 4, 'Tarjeta : ' . $numero_tarjeta);
        $pdf->Text(4, $pagoY + 8, 'Debitado : ' . $pago_tarjeta);
        $pagoY += 12;
    }

    $pdf->Text(2, $pagoY, '-----------------------------------------------------------------------');
    $pdf->SetFont('Arial', 'BI', 8.5);
    $pdf->Text(3, $pagoY + 5, 'Precios en : ' . $moneda);
    $pdf->SetXY(3, $pagoY + 8);
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->MultiCell(70, 3.5, 'Son : ' . $sonletras, 0, 'L');
    $pagoY = $pdf->GetY();
    if ($estado === '2') {
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Text(3, $pagoY + 3, 'Esta venta ha sido al credito');
        $pagoY += 4;
    }
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Text(19, $pagoY + 8, 'GRACIAS POR SU COMPRA');
    $pdf->SetFillColor(0, 0, 0);
    $pdf->Code39(9, $pagoY + 10, $numero_venta, 1, 5);
    $pdf->Text(28, $pagoY + 20, '*' . $numero_venta . '*');
    $pdf->IncludeJS("print('true');");
    $pdf->Output('I', 'Factura_' . $numero_comprobante . '.pdf', true);
} catch (Throwable $e) {
    http_response_code(500);
    exit('ERROR AL IMPRIMIR FACTURA');
}
