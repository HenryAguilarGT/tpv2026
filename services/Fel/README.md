# Modulo FEL

Esta carpeta contiene la frontera portable de FEL para TPV20.

- `FelGatewayInterface` define validacion de NIT y certificacion.
- `EcofacturaGateway` permanece bloqueado hasta disponer de parametros y
  contrato comprobado del sandbox.
- `FelConfigurationRepository` carga una configuracion activa junto con los
  datos fiscales de `parametro`.
- `FelDocumentRepository` crea un unico documento pendiente por venta y genera
  el `request_id` idempotente.

No se incluye todavia un constructor XML: el prototipo Laravel genera un XML
incompleto y no debe convertirse en contrato de produccion. El constructor se
implementara con el ejemplo aceptado y la especificacion obtenida del sandbox.

El modulo no se carga desde el flujo normal mientras `fel_habilitado` sea `0`.

