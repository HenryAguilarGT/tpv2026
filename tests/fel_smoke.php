<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/Fel/bootstrap.php';

use Tpv20\Fel\EcofacturaGateway;
use Tpv20\Fel\EcofacturaXmlBuilder;

function assertFel(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$sale = [
    'codigo_establecimiento' => '1', 'numero_transaccion' => 'V99-20260903010101',
    'fecha_venta' => '2026-09-03 01:01:01', 'moneda_iso' => 'QTG',
    'cliente_nit' => '1234567-K', 'idcliente' => 4,
    'cliente_nombre' => 'CLIENTE & CIA', 'cliente_direccion' => 'GUATEMALA',
    'cliente_email' => 'cliente@example.test', 'exento' => '0.00',
    'items' => [[
        'codigo' => 'PR-01', 'nombre_producto' => 'PRODUCTO & PRUEBA',
        'cantidad' => '1.00', 'precio_unitario' => '112.00',
        'unidad_medida' => 'UNI', 'descuento' => '0.00', 'inventariable' => 1,
    ]],
];

$xml = (new EcofacturaXmlBuilder())->build($sale);
assertFel(str_contains($xml, '<TrnVUn>112.000000</TrnVUn>'), 'El precio IVA incluido fue alterado');
assertFel(str_contains($xml, '<MonCod>GTQ</MonCod>'), 'La moneda QTG no fue normalizada a GTQ');
assertFel(str_contains($xml, 'CLIENTE &amp; CIA'), 'El texto XML no fue escapado');

$gateway = new EcofacturaGateway([
    'activo' => 1, 'base_url' => 'http://example.test', 'cliente' => 'demo',
    'usuario' => 'demo', 'clave' => 'secret', 'verificar_tls' => 1,
]);
$envelope = $gateway->buildSoapEnvelope($xml);
assertFel(str_contains($envelope, '<fel:Documento.Execute>'), 'Falta la operacion SOAP Documento.Execute');
assertFel(str_contains($envelope, '<fel:Xmldoc>&lt;?xml'), 'El XML no fue incluido como texto escapado');
$envelopeDom = new DOMDocument();
assertFel($envelopeDom->loadXML($envelope) === true, 'El sobre SOAP no es XML valido');
$soapResponse = '<?xml version="1.0"?><soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">'
    . '<soap:Body><Respuesta>&lt;DTE NumeroAutorizacion="UUID-PRUEBA" Serie="A" Numero="123"/&gt;</Respuesta>'
    . '</soap:Body></soap:Envelope>';
$parsed = $gateway->parseCertificationResponse($soapResponse, 200);
assertFel($parsed['success'] === true, 'No se reconocio una certificacion exitosa');
assertFel($parsed['uuid'] === 'UUID-PRUEBA' && $parsed['series'] === 'A' && $parsed['number'] === '123', 'Metadatos FEL incorrectos');

$error = $gateway->parseCertificationResponse('<Error Codigo="1050">Documento rechazado</Error>', 200);
assertFel($error['success'] === false && $error['error_code'] === '1050', 'No se reconocio el error del proveedor');

echo "FEL smoke tests: OK\n";
