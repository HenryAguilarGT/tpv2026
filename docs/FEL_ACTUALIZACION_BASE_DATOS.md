# Actualizacion de base de datos para FEL

## Alcance

El archivo `database/updates/2026-09-02_fel_base.sql` agrega la estructura
necesaria para incorporar Facturacion Electronica FEL sin eliminar ni cambiar
los datos actuales del TPV.

Fue escrito para MySQL 5.6 y phpMyAdmin, que corresponden al entorno indicado
en el dump original `mayotu19_collishop -2.sql`. No requiere importar
nuevamente la base completa ni consultar `information_schema`.

Esta primera migracion no activa FEL y no modifica los procedimientos
`sp_insert_venta` ni `sp_insert_detalleventa`. Por tanto, aplicarla por si sola
no cambia el comportamiento del POS.

## Cambios incluidos

### Tabla `parametro`

- `nombre_comercial`: nombre comercial del emisor.
- `codigo_establecimiento`: codigo asignado al establecimiento; inicialmente
  usa `1` hasta ingresar el valor oficial.
- `fel_habilitado`: interruptor general. Queda desactivado (`0`).

El porcentaje de IVA continua procediendo de `parametro.porcentaje_iva`; no se
duplica en las tablas FEL.

En esta aplicacion historica la interfaz usa `parametro.numero_nit` para CUI y
`parametro.numero_nrc` para NIT. El modulo FEL toma el NIT emisor desde
`numero_nrc` para respetar esa correspondencia existente.

### Tabla `venta`

- `modo_facturacion`: `LOCAL` o `FEL`.
- `fel_estado`: resumen operativo, inicialmente `NO_APLICA`.
- `fel_enviado_at`: fecha del ultimo envio aceptado por el proveedor.

Los estados previstos son `NO_APLICA`, `PENDIENTE`, `ENVIANDO`, `CERTIFICADO`
y `FALLIDO`. Se usa `VARCHAR` en lugar de `ENUM` para permitir ajustes sin
alterar la tabla en instalaciones MySQL antiguas.

### Tabla `fel_configuracion`

Guarda proveedor, ambiente, endpoints, usuario técnico, timeouts y la
credencial cifrada. Existe una sola configuracion por empresa y proveedor.

`clave_cifrada` no admite una contraseña en texto plano. El modulo PHP deberá
cifrarla antes de persistirla y evitar incluirla en logs o mensajes de error.

### Tabla `fel_documento`

Relaciona cada venta con su documento electrónico y conserva:

- XML solicitado y respuesta original.
- XML certificado, cuando el proveedor lo entregue.
- UUID, serie, numero y fecha de certificacion.
- Estado y detalle del ultimo error.
- `request_id` idempotente y numero de transaccion.

Los indices unicos impiden crear dos facturas `FACT` para la misma venta,
repetir un `request_id` o registrar dos veces el mismo UUID del proveedor.

### Tabla `fel_intento`

Registra cada intento de comunicacion por separado. Un reintento reutiliza el
mismo documento y `request_id`; no crea otra venta ni otra factura.

## Aplicacion recomendada

1. Hacer una copia de seguridad completa de la base.
2. Confirmar que se selecciono la base utilizada por TPV20.
3. Ejecutar `database/updates/2026-09-02_fel_base.sql` desde phpMyAdmin o el
   cliente MySQL.
4. Verificar que la consulta final muestre las tres tablas FEL.
5. No establecer `fel_habilitado = 1` hasta terminar las pruebas del modulo y
   disponer del contrato oficial de Ecofactura.

Ejemplo desde consola, sustituyendo los marcadores y ejecutándolo desde la
raiz del proyecto:

```text
mysql -u [USUARIO] -p [BASE_TPV20] < database/updates/2026-09-02_fel_base.sql
```

No deben incluirse credenciales reales de Ecofactura dentro del script SQL.

El script de columnas debe ejecutarse una sola vez. MySQL 5.6 no dispone de
`ADD COLUMN IF NOT EXISTS` y el usuario de la aplicacion puede no tener permiso
para consultar `information_schema`. Si se intenta ejecutar nuevamente despues
de una instalacion exitosa, MySQL informara que las columnas ya existen.

## Trabajo de base de datos pendiente

El flujo actual inserta la cabecera y posteriormente cada detalle. El
procedimiento `sp_insert_detalleventa` obtiene la venta mediante
`SELECT MAX(idventa)`, lo cual puede asociar productos con la venta equivocada
si dos cajas venden al mismo tiempo.

La segunda migracion, que debe desarrollarse junto con el cambio PHP, deberá:

1. Hacer que la insercion de cabecera devuelva el `idventa` exacto.
2. Recibir ese `idventa` como parametro obligatorio al insertar detalles.
3. Ejecutar cabecera, detalles, inventario, caja y credito en una sola
   transaccion de la aplicacion.
4. Retornar una unica respuesta JSON al terminar toda la operación.
5. Crear `fel_documento` como `PENDIENTE` solamente para una venta FEL.

No se reemplazan ahora los procedimientos porque el JavaScript, el endpoint
AJAX y el modelo PHP actuales todavía utilizan sus firmas originales. Cambiar
solamente SQL rompería las ventas existentes.

## Recuperacion

La migracion es aditiva. Ante un problema, debe mantenerse `fel_habilitado=0`;
las columnas y tablas nuevas no son utilizadas por el flujo actual. No se
incluye un script automatico de borrado porque eliminar las tablas podría
destruir documentos fiscales o evidencias de auditoria.
