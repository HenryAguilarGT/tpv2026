# Modulo FEL

Esta carpeta contiene la frontera portable de FEL para TPV20.

- `FelGatewayInterface` define validacion de NIT y certificacion.
- `EcofacturaGateway` implementa validacion NIT por GET y certificacion SOAP
  1.1 contra los endpoints documentados en la implementacion Laravel completa.
- `FelConfigurationRepository` carga una configuracion activa junto con los
  datos fiscales de `parametro`.
- `FelDocumentRepository` crea un unico documento pendiente por venta y genera
  el `request_id` idempotente.

`EcofacturaXmlBuilder` genera el formato `stdTWS` documentado. TPV20 maneja
precios finales con IVA incluido, por lo que `TrnVUn` no vuelve a sumar IVA.
La aceptacion definitiva del XML debe comprobarse en sandbox.

El envio se ejecuta despues de confirmar la transaccion local. Cada intento se
registra en `fel_intento`; un fallo de red se conserva como `DESCONOCIDO`.

El modulo no se carga desde el flujo normal mientras `fel_habilitado` sea `0`.
No se implementan aun consulta, descarga ni anulacion porque no se conoce un
contrato verificable para esas operaciones.
