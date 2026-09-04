# Implementacion FEL en TPV20

## Estado actual

La primera etapa deja preparado el flujo de ventas y la frontera de FEL, sin
conectarse a Ecofactura y sin activar facturacion electronica.

### Registro seguro de ventas

El endpoint `web/ajax/ajxventa.php` valida la solicitud y entrega cabecera y
detalles a `VentaModel::Registrar_Venta_Completa()`.

La operación usa:

- Una sola conexión PDO.
- Una sola transacción para venta, comprobante, caja, crédito, detalles,
  inventario, lotes y existencias.
- `lastInsertId()` para identificar la venta exacta.
- Bloqueo de la operación de venta y filas de comprobante/producto.
- Reversión completa ante cualquier error.
- Respuesta JSON única al terminar.

Los procedimientos históricos se conservan porque otros módulos podrían
utilizarlos, pero el POS principal ya no utiliza `sp_insert_venta`,
`sp_insert_detalleventa`, `sp_insert_caja_venta` ni
`sp_insert_credito_venta` para crear una venta normal.

### Impresión

El backend devuelve `idventa`. La interfaz lo codifica de la misma forma que
esperan `Factura.php` y `TicketV.php`, por lo que el reporte consulta esa venta
específica y no la última venta de la tabla.

El botón de registro permanece deshabilitado mientras la petición está en
curso para reducir dobles envíos accidentales.

### Frontera FEL

`services/Fel` contiene contratos y repositorios independientes del framework.
La segunda implementacion Laravel analizada aporto el contrato HTTP/SOAP de
certificacion y el GET de validacion NIT, que ahora estan implementados con
cURL y DOM.

La conexión real se habilitará únicamente después de configurar y probar:

- URL y operación del sandbox.
- Autenticación y encabezados.
- XML aceptado.
- Respuesta real y códigos de error.
- Política de consulta/reintento del proveedor.

El ambiente `PRODUCCION` no puede activarse mientras la variable de entorno
`FEL_ALLOW_PRODUCTION` no tenga el valor `1`. Esta protección sólo debe
retirarse después de completar las pruebas de sandbox.

## Prueba manual requerida

Antes de agregar el selector FEL se debe probar una venta local controlada:

1. Abrir caja.
2. Anotar existencias y comprobantes disponibles.
3. Registrar una venta pequeña desde `?View=POS`.
4. Confirmar que aparece el mensaje de éxito.
5. Imprimir el comprobante y verificar que corresponde a esa venta.
6. Confirmar existencias, salida, caja y correlativo.
7. Probar una venta con tarjeta y, si se utiliza, una venta a crédito.

Si ocurre un error, la venta completa debe revertirse y el mensaje debe
aparecer en la ventana de cobro.
