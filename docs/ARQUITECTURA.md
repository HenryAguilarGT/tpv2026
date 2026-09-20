# Arquitectura y mantenimiento

## Vista general

TPV20 usa una arquitectura MVC ligera construida en PHP. No hay un router de
framework: `index.php` inicia la sesión, selecciona una vista a partir de
`?View=...` y la inserta en el layout configurado.

```text
Navegador
  ├─ GET /?View=POS ──────> index.php ─> config/app.conf.php
  │                                      └─> layout + view
  └─ AJAX /web/ajax/*.php ─> controller ─> model ─> PDO/MySQL
                                        └─> services/Fel
```

Gran parte de las reglas históricas reside en procedimientos almacenados. El
flujo de venta actual es una excepción importante: registra la operación completa
mediante `VentaModel::Registrar_Venta_Completa()` dentro de una transacción PDO.

## Directorios

| Ruta | Responsabilidad |
| --- | --- |
| `index.php` | Entrada web, sesión y selección de vista. |
| `config/` | Rutas, autocarga, zona horaria y configuración local. |
| `controller/` | Fachadas entre endpoints/vistas y modelos. |
| `model/` | Consultas PDO y llamadas a procedimientos almacenados. |
| `view/` | Pantallas PHP de cada módulo. |
| `layout/` | Marcos HTML para login, inicio, pantallas generales y POS. |
| `includes/` | Menú, pie y encabezado de tickets compartidos. |
| `web/ajax/` | Endpoints usados por el JavaScript del frontend. |
| `web/custom-js/` | Comportamiento de pantallas y peticiones AJAX. |
| `web/assets/` | CSS, JavaScript, fuentes e imágenes de terceros. |
| `reportes/` | Reportes PDF, tickets y códigos de barras; incluye FPDF/TCPDF. |
| `services/Fel/` | Integración portable con el certificador FEL. |
| `database/updates/` | Migraciones incrementales de base de datos. |
| `bin/` | Instalación, estado y ejecución de migraciones desde CLI. |
| `install/` | Asistente web para instalaciones nuevas y vacías. |
| `tests/` | Pruebas ejecutables desde PHP CLI. |
| `src/Mike42/Escpos/` | Biblioteca incluida para impresoras ESC/POS. |

## Ciclo de una petición

### Renderizado de pantalla

1. `index.php` inicia o recupera la sesión.
2. Sin `user_id`, fuerza la vista `Login`; con sesión usa el parámetro `View`.
3. `config/app.conf.php` traduce el nombre público a una vista y un layout.
4. El layout carga la vista y sus recursos.
5. Una ruta desconocida termina en `view/404.vw.php`.

Para agregar una pantalla, cree su vista, modelo/controlador si son necesarios,
registre una entrada en `$conf` y agregue el enlace autorizado al menú.

### Operación AJAX

Las pantallas definen URLs consumidas por archivos de `web/custom-js/`. Los
endpoints `web/ajax/ajx*.php` validan el nombre de proceso y llaman una clase de
`controller/`; los `reload-*.php` devuelven fragmentos HTML o datos para tablas.
La autocarga busca simultáneamente:

```text
MiModulo -> model/MiModulo_model.php -> clase MiModuloModel
         -> controller/MiModulo_controller.php -> clase MiModulo
```

Al crear endpoints nuevos, use rutas basadas en `__DIR__`, compruebe sesión y
rol, valide todos los campos, utilice sentencias preparadas y devuelva una sola
respuesta JSON con el encabezado HTTP correspondiente.

## Modelo de datos

El esquema base tiene cuatro grupos principales:

- Catálogo: `producto`, `categoria`, `marca`, `presentacion`, `perecedero`.
- Operación: `venta`, `detalleventa`, `compra`, `detallecompra`, `caja` y
  `caja_movimiento`.
- Relaciones comerciales: `cliente`, `proveedor`, `credito`,
  `creditoproveedor`, `abono`, `abonoproveedor`, `apartado` y `cotizacion`.
- Control: `usuario`, `empleado`, `inventario`, `entrada`, `salida`,
  `comprobante`, `tiraje_comprobante` y `parametro`.

Las vistas `view_*` alimentan listados y reportes. Los procedimientos `sp_*`
implementan una parte considerable de altas, anulaciones, movimientos y
consultas. Los disparadores mantienen algunas relaciones derivadas. Por ello,
una copia solo de las tablas no constituye un respaldo funcional.

FEL agrega `fel_configuracion`, `fel_documento` y `fel_intento`. Consulte la
documentación FEL antes de modificar sus estados o reintentos.

## Venta e inventario

El POS envía cabecera y renglones a `web/ajax/ajxventa.php`. El modelo bloquea
los recursos necesarios y confirma en conjunto venta, detalle, comprobante,
caja, crédito, salidas, lotes y existencias. Un fallo debe revertir toda la
transacción. La certificación FEL ocurre después del commit local y registra cada
intento, por lo que un problema remoto no debe duplicar la venta.

Al cambiar este flujo, pruebe como mínimo contado, tarjeta, crédito, producto
perecedero, stock insuficiente, doble envío, anulación y fallo del certificador.

## FEL

`FelGatewayInterface` separa la aplicación del proveedor. La implementación
actual, `EcofacturaGateway`, usa cURL para validar NIT y certificar mediante
SOAP; `EcofacturaXmlBuilder` construye el documento y los repositorios persisten
configuración, documento e intentos.

Producción está bloqueada salvo que `FEL_ALLOW_PRODUCTION=1`. Primero configure
una fila activa desde **FEL-Configuración**, aplique la migración y complete las
pruebas contra sandbox descritas en `docs/FEL_IMPLEMENTACION.md`.

## Convenciones de mantenimiento

- Mantenga compatibilidad con PHP 8 y `declare(strict_types=1)` en archivos
  nuevos.
- Use `config/autoload.php`; no agregue rutas relativas dependientes del
  directorio de ejecución.
- Use PDO preparado. No concatene entradas de usuario en SQL.
- Encapsule operaciones relacionadas en una transacción.
- Registre detalles internos con `error_log`, pero entregue mensajes seguros al
  navegador.
- Agregue migraciones nuevas a `database/updates/` con prefijo `AAAA-MM-DD`;
  no reescriba un volcado ya desplegado.
- No edite bibliotecas incluidas en `src/`, `reportes/fpdf/` o
  `reportes/tcpdf/` salvo que se esté actualizando deliberadamente el proveedor.

## Respaldo y recuperación

El respaldo debe incluir todas las tablas, datos, vistas, procedimientos,
funciones y disparadores. Ejemplo conceptual:

```bash
mysqldump --single-transaction --routines --triggers --events \
  -u USUARIO -p NOMBRE_BASE > tpv20-respaldo.sql
```

Guarde los respaldos fuera del directorio web y cifrados si contienen datos
reales. Practique la restauración en otro esquema: importar sin errores no basta;
se debe iniciar sesión y probar una consulta, una venta controlada y un reporte.

Para restaurar, importe el respaldo en una base separada con collation
`utf8mb4_general_ci` y apunte `config/database.local.php` a esa base. No use
`bin/install.php`: ese comando está reservado para bases vacías. Si el respaldo
contiene `schema_migrations`, use `bin/status.php` y `bin/migrate.php`; en una
base heredada sin historial, audite antes las columnas, índices y rutinas ya
instaladas para evitar aplicar dos veces un cambio manual.

## Diagnóstico rápido

| Síntoma | Revisar |
| --- | --- |
| Error al conectar | Servicio MySQL, valores de `config/database.local.php`, permisos de lectura y extensión `pdo_mysql`. |
| Error al importar | Permisos de rutinas/vistas, cláusulas `DEFINER`, versión SQL. |
| Pantalla 404 | Clave exacta de `View` en `config/app.conf.php`. |
| AJAX devuelve HTML/error | Sesión, log de PHP/Apache, URL y nombre de `proceso`. |
| Horas incorrectas | `APP_TIMEZONE` y tablas de zona horaria del servidor SQL. |
| PDF o ticket falla | Permisos de impresora, extensiones de imagen y biblioteca de reporte. |
| FEL no envía | Migración, configuración activa, cURL/DOM, TLS y ambiente. |

Los archivos `error_log` presentes pueden contener información sensible y no
deben publicarse. En producción configure el servidor para escribir logs fuera
del document root y negar acceso HTTP a configuración, `.env`, `.sql`, `docs/`, `tests/` y
directorios internos.
