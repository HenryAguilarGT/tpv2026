-- TPV20 - Estructura base para Facturacion Electronica FEL
-- Compatible con MySQL 5.6 / MariaDB equivalente.
-- Ejecutar sobre la base existente de TPV20, una sola vez y con respaldo previo.
-- Esta migracion NO activa FEL ni modifica el flujo actual de ventas.

SET NAMES utf8mb4;

-- Datos fiscales que complementan la tabla parametro existente.
ALTER TABLE `parametro`
  ADD COLUMN `nombre_comercial` VARCHAR(150) NULL AFTER `nombre_empresa`,
  ADD COLUMN `codigo_establecimiento` VARCHAR(20) NOT NULL DEFAULT '1'
    AFTER `numero_nrc`,
  ADD COLUMN `fel_habilitado` TINYINT(1) NOT NULL DEFAULT 0
    AFTER `codigo_establecimiento`;

-- Estado resumido en venta. El detalle tecnico y auditable se conserva en
-- fel_documento y fel_intento.
ALTER TABLE `venta`
  ADD COLUMN `modo_facturacion` VARCHAR(10) NOT NULL DEFAULT 'LOCAL'
    AFTER `tipo_comprobante`,
  ADD COLUMN `fel_estado` VARCHAR(20) NOT NULL DEFAULT 'NO_APLICA'
    AFTER `modo_facturacion`,
  ADD COLUMN `fel_enviado_at` DATETIME NULL AFTER `fel_estado`;

-- Credenciales y endpoints del certificador. clave_cifrada debe contener un
-- valor cifrado por la aplicacion; nunca se debe guardar o registrar la clave
-- en texto plano.
CREATE TABLE IF NOT EXISTS `fel_configuracion` (
  `idfelconfiguracion` INT(11) NOT NULL AUTO_INCREMENT,
  `idparametro` INT(11) NOT NULL,
  `proveedor` VARCHAR(40) NOT NULL DEFAULT 'ECOFACTURA',
  `cliente` VARCHAR(150) NOT NULL,
  `usuario` VARCHAR(150) NOT NULL,
  `clave_cifrada` TEXT NOT NULL,
  `base_url` VARCHAR(255) NOT NULL,
  `wsdl_nit` VARCHAR(255) DEFAULT NULL,
  `ambiente` VARCHAR(15) NOT NULL DEFAULT 'PRUEBAS',
  `timeout_conexion` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `timeout_respuesta` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `verificar_tls` TINYINT(1) NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha_creacion` DATETIME NOT NULL,
  `fecha_actualizacion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`idfelconfiguracion`),
  UNIQUE KEY `uq_fel_config_parametro_proveedor` (`idparametro`, `proveedor`),
  KEY `idx_fel_config_activo` (`activo`),
  CONSTRAINT `fk_fel_config_parametro`
    FOREIGN KEY (`idparametro`) REFERENCES `parametro` (`idparametro`)
    ON DELETE NO ACTION ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un registro representa el documento FEL de una venta. request_id debe
-- generarse una sola vez y reutilizarse en cualquier reintento.
CREATE TABLE IF NOT EXISTS `fel_documento` (
  `idfeldocumento` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idventa` INT(11) NOT NULL,
  `idfelconfiguracion` INT(11) NOT NULL,
  `proveedor` VARCHAR(40) NOT NULL DEFAULT 'ECOFACTURA',
  `tipo_documento` VARCHAR(10) NOT NULL DEFAULT 'FACT',
  `request_id` CHAR(36) NOT NULL,
  `numero_transaccion` VARCHAR(60) NOT NULL,
  `estado` VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
  `xml_solicitud` LONGTEXT,
  `respuesta_raw` LONGTEXT,
  `xml_certificado` LONGTEXT,
  `uuid` VARCHAR(120) DEFAULT NULL,
  `serie` VARCHAR(60) DEFAULT NULL,
  `numero` VARCHAR(60) DEFAULT NULL,
  `codigo_error` VARCHAR(60) DEFAULT NULL,
  `mensaje_error` TEXT,
  `fecha_certificacion` DATETIME DEFAULT NULL,
  `fecha_creacion` DATETIME NOT NULL,
  `fecha_actualizacion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`idfeldocumento`),
  UNIQUE KEY `uq_fel_documento_venta_tipo` (`idventa`, `tipo_documento`),
  UNIQUE KEY `uq_fel_documento_request` (`request_id`),
  UNIQUE KEY `uq_fel_documento_proveedor_uuid` (`proveedor`, `uuid`),
  KEY `idx_fel_documento_estado` (`estado`),
  KEY `idx_fel_documento_config` (`idfelconfiguracion`),
  CONSTRAINT `fk_fel_documento_venta`
    FOREIGN KEY (`idventa`) REFERENCES `venta` (`idventa`)
    ON DELETE NO ACTION ON UPDATE CASCADE,
  CONSTRAINT `fk_fel_documento_config`
    FOREIGN KEY (`idfelconfiguracion`)
    REFERENCES `fel_configuracion` (`idfelconfiguracion`)
    ON DELETE NO ACTION ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Auditoria de comunicaciones. Puede haber varios intentos para un mismo
-- documento, pero nunca se crea otra venta ni otro request_id al reintentar.
CREATE TABLE IF NOT EXISTS `fel_intento` (
  `idfelintento` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idfeldocumento` BIGINT UNSIGNED NOT NULL,
  `numero_intento` SMALLINT UNSIGNED NOT NULL,
  `estado` VARCHAR(20) NOT NULL,
  `http_status` SMALLINT UNSIGNED DEFAULT NULL,
  `codigo_respuesta` VARCHAR(60) DEFAULT NULL,
  `mensaje` TEXT,
  `respuesta_raw` LONGTEXT,
  `inicio_at` DATETIME NOT NULL,
  `fin_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`idfelintento`),
  UNIQUE KEY `uq_fel_intento_documento_numero`
    (`idfeldocumento`, `numero_intento`),
  CONSTRAINT `fk_fel_intento_documento`
    FOREIGN KEY (`idfeldocumento`) REFERENCES `fel_documento` (`idfeldocumento`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Verificacion rapida posterior a la instalacion, sin requerir acceso a
-- information_schema.
SHOW TABLES LIKE 'fel_%';
