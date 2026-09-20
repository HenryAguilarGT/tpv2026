# TPV20

TPV20 es un sistema web de punto de venta para comercios. Centraliza ventas,
compras, caja, inventario, clientes, proveedores, créditos, apartados, taller,
cotizaciones, reportes e integración con Factura Electrónica en Línea (FEL) de
Guatemala.

El proyecto es una aplicación PHP tradicional, sin framework ni proceso de
compilación. Se ejecuta directamente sobre Apache y MySQL/MariaDB.

## Funcionalidad

- Punto de venta con pagos en efectivo, tarjeta y crédito.
- Control de caja, movimientos, aperturas, cierres y cortes Z.
- Catálogo, existencias, kardex, inventarios y productos perecederos.
- Compras, proveedores, historial de precios y créditos de proveedor.
- Clientes, cotizaciones y apartados.
- Órdenes de taller y asignación de técnicos.
- Usuarios con perfiles administrador y operador.
- Comprobantes imprimibles, tickets, facturas y códigos de barras.
- Certificación FEL opcional mediante Ecofactura.

## Requisitos

- Apache 2.4 o equivalente con PHP integrado.
- PHP 8.0 o posterior. El entorno mantenido actualmente usa PHP 8.3.
- Extensiones PHP: `pdo_mysql`, `curl`, `dom`/`xml`, `json` y `mbstring`.
- MySQL 5.6+ o una versión compatible de MariaDB.
- Navegador moderno con JavaScript habilitado.
- Una impresora compatible con ESC/POS, solo si se utilizará impresión
  directa.

No hay dependencias de Composer o npm: las bibliotecas PHP y los recursos del
frontend están incluidos en el repositorio.

## Instalación automática

### Desde el navegador

Abra `http://localhost/tpv2026/install/` y complete el asistente. La pantalla
verifica requisitos, solicita la conexión MySQL, crea una base nueva y vacía,
aplica las migraciones y configura el administrador. Al finalizar crea
`config/installed.lock.php`; mientras exista, `/install` queda bloqueado.

En Linux, el usuario de Apache necesita escritura únicamente en `config/`.
Puede concederse sin abrir permisos globales mediante ACL:

```bash
setfacl -m u:www-data:rwx config
```

El instalador web nunca sobrescribe una base con tablas. Para habilitarlo de
nuevo se debe eliminar deliberadamente `config/installed.lock.php`, preferiblemente
después de respaldar la instalación actual.

### Desde terminal

El instalador crea la base, importa el esquema heredado, elimina los `DEFINER`
del servidor original, aplica todas las migraciones pendientes y genera
`config/database.local.php`. El archivo se ejecuta como PHP y no expone sus
credenciales si alguien solicita su URL directamente:

```bash
php bin/install.php \
  --host=localhost \
  --database=tpv20 \
  --user=root \
  --password='clave-mysql'
```

Si no se pasa `--admin-password`, el instalador genera una contraseña temporal
aleatoria y la muestra una sola vez al terminar. También se puede indicar:

```bash
php bin/install.php --admin-user=admin --admin-password='ClaveSegura1'
```

La base debe estar vacía. El instalador se detiene si detecta tablas para evitar
sobrescribir una instalación existente.

### Actualizaciones

Después de actualizar el código sólo se ejecutan migraciones que aún no han
sido registradas:

```bash
php bin/status.php
php bin/migrate.php
```

Cada migración se registra en `schema_migrations` junto con su checksum. Si un
archivo ya aplicado cambia, la actualización se detiene para evitar estados de
base de datos ambiguos.

### Restaurar o conectar una base existente

No use `bin/install.php` sobre una base restaurada. Cree la base con
`utf8mb4_general_ci`, importe el respaldo y configure su nombre y credenciales
en `config/database.local.php`. Después compruebe la conexión:

```bash
php -r 'require "model/Conexion.php"; echo Conexion::Conectar()->query("SELECT DATABASE()")->fetchColumn(), PHP_EOL;'
```

Si el respaldo incluye `schema_migrations`, ejecute `php bin/status.php` y
después `php bin/migrate.php`. Si es una base antigua sin esa tabla, revise
primero qué cambios ya fueron aplicados manualmente: ejecutar todas las
migraciones sin esa revisión puede intentar crear columnas o índices existentes.

## Instalación manual de respaldo

1. Coloque el repositorio bajo el directorio público de Apache. En WampServer,
   por ejemplo, la ruta puede ser `C:\wamp64\www\tpv20`.
2. Cree una base de datos vacía con juego de caracteres `utf8mb4`:

   ```sql
   CREATE DATABASE tpv20 CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   ```

3. Importe el esquema base `mayotu19_collishop -2.sql` en esa base. El volcado
   contiene tablas, vistas, procedimientos y disparadores, por lo que el usuario
   importador necesita permisos para crearlos.
4. Aplique las migraciones de `database/updates/` en orden cronológico. Esta
   ruta manual se conserva para recuperación; para instalaciones normales use
   `bin/install.php`.

   Por ejemplo, la migración FEL:

   ```bash
   mysql -u root -p tpv20 < database/updates/2026-09-02_fel_base.sql
   ```

5. Copie `config/database.local.example.php` como
   `config/database.local.php` y ajuste la conexión:

   ```php
   return [
       'DB_DRIVER' => 'mysql',
       'DB_HOST' => 'localhost',
       'DB_PORT' => 3306,
       'DB_NAME' => 'tpv20',
       'DB_USER' => 'root',
       'DB_PASS' => '',
       'APP_TIMEZONE' => 'America/Guatemala',
   ];
   ```

6. Inicie Apache y MySQL, y abra `http://localhost/tpv20/`.

El archivo `mayotu19_collishop.sql` se conserva como un volcado histórico. Para
una instalación nueva se recomienda el archivo `-2` y luego las migraciones de
`database/updates/` en orden cronológico.

> Algunos objetos del volcado incluyen un `DEFINER` del servidor de origen. Si
> MySQL rechaza la importación por permisos o porque ese usuario no existe,
> elimine las cláusulas `DEFINER=...` de una copia del volcado antes de
> importarla. No modifique el respaldo original.

## Configuración

La conexión se lee primero de `config/database.local.php`. `TPV_ENV_FILE` y
`config/.env` se admiten por compatibilidad con instalaciones anteriores. Si
ningún archivo existe, la aplicación
intenta conectarse a `localhost`, base `tpv20`, usuario `root` y contraseña
vacía. Esos valores solo son apropiados para desarrollo local.

| Variable | Uso | Valor predeterminado |
| --- | --- | --- |
| `DB_DRIVER` | Controlador PDO | `mysql` |
| `DB_HOST` | Servidor de base de datos | `localhost` |
| `DB_PORT` | Puerto de MySQL | `3306` |
| `DB_NAME` | Nombre de la base | `tpv20` |
| `DB_USER` | Usuario de la base | `root` |
| `DB_PASS` | Contraseña de la base | vacía |
| `APP_TIMEZONE` | Zona horaria de PHP y sesión MySQL | `America/Guatemala` |
| `FEL_ALLOW_PRODUCTION` | Permite seleccionar FEL productivo | no permitido |

Los datos de empresa, moneda, comprobantes y credenciales FEL se administran
desde las pantallas de parámetros. Nunca se debe versionar
`config/database.local.php`, `config/.env` ni un volcado que contenga
credenciales o información real de clientes.

## Uso inicial

1. Inicie sesión con un usuario existente en la base importada.
2. Complete **Parámetros > Datos de la empresa** y configure monedas,
   comprobantes y tirajes.
3. Registre categorías, presentaciones, marcas y productos.
4. Abra la caja del día.
5. Abra el inventario del mes si se utilizará kardex.
6. Registre una venta de prueba y compruebe ticket, caja y existencias.

El administrador (`tipo_usuario = 1`) ve todos los módulos. El operador dispone
de las funciones cotidianas de producto, cotización, caja, venta, crédito y
kardex.

## Pruebas

El repositorio incluye una prueba de humo para la construcción XML y el manejo
de respuestas FEL. No realiza conexiones externas:

```bash
php tests/fel_smoke.php
```

Para revisar sintaxis de un archivo modificado:

```bash
php -l ruta/al/archivo.php
```

No existe todavía una suite automatizada para los flujos principales. Las
ventas, anulaciones, caja e inventario deben validarse en una base de prueba.

## Documentación técnica

- [Arquitectura y guía de mantenimiento](docs/ARQUITECTURA.md)
- [Implementación FEL](docs/FEL_IMPLEMENTACION.md)
- [Actualización de base de datos FEL](docs/FEL_ACTUALIZACION_BASE_DATOS.md)
- [Componentes del servicio FEL](services/Fel/README.md)

## Seguridad y operación

Este es un sistema heredado que requiere controles adicionales antes de
exponerlo a Internet. En particular, el inicio de sesión compara contraseñas en
texto legible, el frontend solo las transforma con Base64, y varios endpoints
AJAX no implementan protección CSRF de forma uniforme. Mantenga la aplicación
en una red de confianza, use un usuario MySQL con privilegios mínimos, HTTPS,
copias de seguridad probadas y restricción de acceso a `config/`, volcados SQL y
archivos de log. La migración a hashes con `password_hash()`/`password_verify()`
debe planificarse antes de un despliegue público.
