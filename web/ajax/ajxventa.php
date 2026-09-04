<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/money_string.php';
require_once __DIR__ . '/../../config/autoload.php';

$funcion = new Venta();

$idproducto = isset($_GET['idproducto']) ? trim((string) $_GET['idproducto']) : '';
if ($idproducto !== '') {
    $funcion->Fechas_Vencimiento($idproducto);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Metodo no permitido']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    if (empty($_SESSION['user_id'])) {
        throw new RuntimeException('La sesion ha expirado. Inicie sesion nuevamente');
    }

    $cuantos = filter_input(INPUT_POST, 'cuantos', FILTER_VALIDATE_INT);
    $stringdatos = isset($_POST['stringdatos']) ? (string) $_POST['stringdatos'] : '';
    if (!$cuantos || $cuantos < 1 || $stringdatos === '') {
        throw new RuntimeException('La venta no contiene productos validos');
    }

    $pagado = isset($_POST['pagado']) && (string) $_POST['pagado'] === '1';
    $tipoPagoCodigo = isset($_POST['tipo_pago']) ? (string) $_POST['tipo_pago'] : '';
    $tiposPago = ['1' => 'EFECTIVO', '2' => 'TARJETA', '3' => 'EFECTIVO Y TARJETA'];
    if (!isset($tiposPago[$tipoPagoCodigo])) {
        throw new RuntimeException('Seleccione un metodo de pago valido');
    }

    $comprobante = filter_input(INPUT_POST, 'comprobante', FILTER_VALIDATE_INT);
    if (!$comprobante) {
        throw new RuntimeException('Seleccione un comprobante valido');
    }

    $idclienteRaw = isset($_POST['idcliente']) ? trim((string) $_POST['idcliente']) : '';
    $idcliente = $idclienteRaw === '' ? null : filter_var($idclienteRaw, FILTER_VALIDATE_INT);
    if ($idclienteRaw !== '' && !$idcliente) {
        throw new RuntimeException('Seleccione un cliente valido');
    }

    $detalles = [];
    $filas = explode('#', $stringdatos);
    for ($i = 0; $i < $cuantos; $i++) {
        if (!isset($filas[$i]) || trim($filas[$i]) === '') {
            throw new RuntimeException('El detalle de la venta esta incompleto');
        }
        $campos = explode('|', $filas[$i]);
        if (count($campos) !== 7) {
            throw new RuntimeException('El formato del detalle de venta no es valido');
        }

        [$detalleId, $cantidad, $precio, $exentoDetalle, $descuentoDetalle, $fechaVence, $importe] = $campos;
        if (!ctype_digit(trim($detalleId)) || (float) $cantidad <= 0 || (float) $precio < 0 || (float) $importe < 0) {
            throw new RuntimeException('Uno de los productos contiene valores invalidos');
        }

        $fechaVence = trim($fechaVence);
        if ($fechaVence !== '') {
            $fecha = DateTimeImmutable::createFromFormat('!d/m/Y', $fechaVence);
            $erroresFecha = DateTimeImmutable::getLastErrors();
            if (!$fecha || ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))) {
                throw new RuntimeException('Una fecha de vencimiento no es valida');
            }
            $fechaVence = $fecha->format('Y-m-d');
        }

        $detalles[] = [
            'idproducto' => (int) $detalleId,
            'cantidad' => number_format((float) $cantidad, 2, '.', ''),
            'precio_unitario' => number_format((float) $precio, 2, '.', ''),
            'exento' => number_format((float) $exentoDetalle, 2, '.', ''),
            'descuento' => number_format((float) $descuentoDetalle, 2, '.', ''),
            'fecha_vence' => $fechaVence ?: null,
            'importe' => number_format((float) $importe, 2, '.', ''),
        ];
    }

    $decimal = static function (string $campo): string {
        $valor = isset($_POST[$campo]) ? trim((string) $_POST[$campo]) : '0';
        if ($valor === '' || !is_numeric($valor)) {
            $valor = '0';
        }
        return number_format((float) $valor, 2, '.', '');
    };

    $total = $decimal('total');
    if ((float) $total <= 0) {
        throw new RuntimeException('No se puede registrar una venta con valor 0.00');
    }

    $modoFacturacion = strtoupper(trim((string) ($_POST['modo_facturacion'] ?? 'LOCAL')));
    if (!in_array($modoFacturacion, ['LOCAL', 'FEL'], true)) {
        throw new RuntimeException('Seleccione un modo de facturacion valido');
    }
    if ($modoFacturacion === 'FEL' && !$idcliente) {
        throw new RuntimeException('Seleccione un cliente o consulte su NIT para facturacion FEL');
    }

    $venta = [
        'tipo_pago' => $tiposPago[$tipoPagoCodigo],
        'tipo_comprobante' => (int) $comprobante,
        'modo_facturacion' => $modoFacturacion,
        'sumas' => $decimal('sumas'),
        'iva' => $decimal('iva'),
        'exento' => $decimal('exento'),
        'retenido' => $decimal('retenido'),
        'descuento' => $decimal('descuento'),
        'total' => $total,
        'sonletras' => num2letras($total),
        'pago_efectivo' => $decimal('efectivo'),
        'pago_tarjeta' => $decimal('pago_tarjeta'),
        'numero_tarjeta' => preg_replace('/[^0-9]/', '', (string) ($_POST['numero_tarjeta'] ?? '')),
        'tarjeta_habiente' => trim((string) ($_POST['tarjeta_habiente'] ?? '')),
        'cambio' => $decimal('cambio'),
        'estado' => $pagado ? 1 : 2,
        'idcliente' => $idcliente,
        'idusuario' => (int) $_SESSION['user_id'],
    ];

    $resultado = $funcion->Registrar_Venta_Completa($venta, $detalles);
    if (($resultado['status'] ?? 'error') === 'success' && $modoFacturacion === 'FEL') {
        require_once __DIR__ . '/../../services/Fel/bootstrap.php';
        $felService = new \Tpv20\Fel\FelService(Conexion::Conectar());
        $resultado['fel'] = $felService->certifySale((int) $resultado['idventa']);
        $resultado['message'] = $resultado['fel']['status'] === 'certified'
            ? 'Venta registrada y factura FEL certificada'
            : 'Venta registrada; la factura FEL no fue certificada';
    }
    if (($resultado['status'] ?? 'error') !== 'success') {
        http_response_code(422);
    }
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'message' => $e instanceof RuntimeException ? $e->getMessage() : 'No fue posible procesar la venta',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
