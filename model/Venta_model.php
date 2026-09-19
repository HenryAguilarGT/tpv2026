<?php

	require_once('Conexion.php');

	class VentaModel extends Conexion
	{


		public static function Ver_Moneda_Reporte(){

			$dbconec = Conexion::Conectar();

			try {
				$query = "CALL sp_view_money()";
				$stmt = $dbconec->prepare($query);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;

			} catch (Exception $e) {

				echo "Error al cargar el listado";
			}

		}

		public static function Listar_Ventas_Totales($criterio,$date,$date2,$estado)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_consulta_ventas_totales(:criterio,:date,:date2,:estado);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":criterio",$criterio);
				$stmt->bindParam(":date",$date);
				$stmt->bindParam(":date2",$date2);
				$stmt->bindParam(":estado",$estado);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Listar_Ventas_Detalle($criterio,$date,$date2,$estado)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_consulta_ventas_detalle(:criterio,:date,:date2,:estado);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":criterio",$criterio);
				$stmt->bindParam(":date",$date);
				$stmt->bindParam(":date2",$date2);
				$stmt->bindParam(":estado",$estado);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}


		public static function Listar_Ventas($criterio,$date,$date2,$estado)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$params = [];
				$where = [];

				switch ($criterio) {
					case 'MES':
						if ($date === '') {
							$where[] = "DATE_FORMAT(v.fecha_venta, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
						} else {
							$where[] = "DATE_FORMAT(v.fecha_venta, '%m-%Y') = :mes";
							$params[':mes'] = $date;
						}
						break;

					case 'FECHAS':
						if ($date === '' || $date2 === '') {
							$where[] = "DATE_FORMAT(v.fecha_venta, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
						} else {
							$where[] = 'DATE(v.fecha_venta) BETWEEN :desde AND :hasta';
							$params[':desde'] = $date;
							$params[':hasta'] = $date2;
						}
						break;

					case 'HOY':
						$where[] = 'DATE(v.fecha_venta) = CURDATE()';
						break;

					default:
						throw new InvalidArgumentException('Criterio de ventas no valido');
				}

				if ($estado !== '' && $estado !== null) {
					$where[] = 'v.estado = :estado';
					$params[':estado'] = $estado;
				}

				// Consultar la cabecera evita duplicar una venta por cada producto y
				// funciona con ONLY_FULL_GROUP_BY, habilitado por defecto en MySQL 8.
				$query = 'SELECT v.*, v.estado AS estado_venta,
					v.exento AS total_exento, v.descuento AS total_descuento,
					cl.nombre_cliente AS cliente,
					CONCAT(u.nombre_empleado, " ", u.apellido_empleado) AS empleado,
					c.nombre_comprobante
					FROM venta v
					INNER JOIN comprobante c ON c.idcomprobante = v.tipo_comprobante
					INNER JOIN view_usuarios u ON u.idusuario = v.idusuario
					LEFT JOIN cliente cl ON cl.idcliente = v.idcliente
					WHERE ' . implode(' AND ', $where) .
					' ORDER BY v.fecha_venta DESC, v.idventa DESC';
				$stmt = $dbconec->prepare($query);
				foreach ($params as $param => $value) {
					$stmt->bindValue($param, $value);
				}
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					$ventas = $stmt->fetchAll();
					foreach ($ventas as &$venta) {
						// Las instalaciones pueden tener IDs distintos para cada comprobante.
						$venta['tipo_comprobante'] = $venta['nombre_comprobante'];
					}
					unset($venta);
					return $ventas;
				}


				$dbconec = null;
			} catch (Exception $e) {

				error_log('Sales listing failed: ' . $e->getMessage());
				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}


		public static function Imprimir_Ticket_Venta($idventa)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_imprimir_ticket(:idventa);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Imprimir_Factura_DetalleVenta($idventa)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_detalle_imprimir_factura_venta(:idventa);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt;
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}   

		public static function Imprimir_Ticket_DetalleVenta($idventa)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_detalle_imprimir_ticket_venta(:idventa);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt;
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Imprimir_Corte_Z_Dia($date)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "SELECT
					COALESCE(MIN(v.numero_venta), '0') AS p_desde_impreso,
					COALESCE(MAX(v.numero_venta), '0') AS p_hasta_impreso,
					COALESCE(SUM(v.sumas), 0.00) AS p_venta_gravada,
					COALESCE(SUM(v.iva), 0.00) AS p_venta_iva,
					COALESCE(SUM(v.exento), 0.00) AS p_total_exento,
					COALESCE(SUM(v.sumas + v.iva), 0.00) AS p_total_gravado,
					COALESCE(SUM((v.sumas + v.iva + v.exento) - v.descuento), 0.00) AS p_total_venta
				FROM venta v
				WHERE DATE(v.fecha_venta) = :date
				  AND v.estado = 1";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":date",$date);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt;
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Imprimir_Corte_Z_Mes($date)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "SELECT
					COALESCE(MIN(v.numero_venta), '0') AS p_desde_impreso,
					COALESCE(MAX(v.numero_venta), '0') AS p_hasta_impreso,
					COALESCE(SUM(v.sumas), 0.00) AS p_venta_gravada,
					COALESCE(SUM(v.iva), 0.00) AS p_venta_iva,
					COALESCE(SUM(v.exento), 0.00) AS p_total_exento,
					COALESCE(SUM(v.sumas + v.iva), 0.00) AS p_total_gravado,
					COALESCE(SUM((v.sumas + v.iva + v.exento) - v.descuento), 0.00) AS p_total_venta
				FROM venta v
				WHERE DATE_FORMAT(v.fecha_venta, '%m-%Y') = :date
				  AND v.estado = 1";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":date",$date);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt;
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}
		public static function Listar_Detalle($idventa)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_detalleventa(:idventa);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Listar_Info($idventa)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_venta(:idventa);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Count_Ventas($criterio,$date,$date2)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_count_ventas(:criterio,:date,:date2);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":criterio",$criterio);
				$stmt->bindParam(":date",$date);
				$stmt->bindParam(":date2",$date2);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		 public static function Autocomplete_Producto($search){

			try {

			$sugg_json = [];    // this is for displaying json data as a autosearch suggestion
			$json_row = [];     // this is for stroring mysql results in json string

			$keyword = preg_replace('/\s+/', ' ', $search); // it will replace multiple spaces from the input.

			$query = "CALL sp_search_producto_venta(:search)";
			$stmt = Conexion::Conectar()->prepare($query);
			$stmt->bindParam(":search", $keyword);
			$stmt->execute();

			if ($stmt->rowCount() > 0){

			while($recResult = $stmt->fetch(PDO::FETCH_ASSOC)) {

				$json_row["value"] = $recResult['idproducto'];
				$json_row["label"] = $recResult['codigo_barra'].' - '.
				$recResult['nombre_producto'];
				$json_row["producto"] = $recResult['nombre_producto'];
				$json_row["precio_venta"] = $recResult['precio_venta'];
				$json_row["precio_venta_mayoreo"] = $recResult['precio_venta_mayoreo'];
				$json_row["precio_venta_3"] = $recResult['precio_venta_3'];
				$json_row["stock"] = $recResult['stock'];
				$json_row["exento"] = $recResult['exento'];
				$json_row["perecedero"] = $recResult['perecedero'];
				$json_row["inventariable"] = $recResult['inventariable'];
				$json_row["datos"] = $recResult['nombre_marca'].' - '.$recResult['siglas'];

				array_push($sugg_json, $json_row);
			}

			} else {

				$json_row["value"] = "";
				$json_row["label"] = "";
				$json_row["datos"] = "";
				array_push($sugg_json, $json_row);
			}


			 $jsonOutput = json_encode($sugg_json, JSON_UNESCAPED_SLASHES);
 			 print $jsonOutput;


			} catch (Exception $e) {

				error_log('Product autocomplete failed: ' . $e->getMessage());
				echo "Error al cargar el listado";
			}

		  }


			public static function Fechas_Vencimiento($idproducto){

				try {

					$query = "CALL sp_fechas_vencimiento(:idproducto)";
					$stmt = Conexion::Conectar()->prepare($query);
					$stmt->bindParam(":idproducto",$idproducto);
					$stmt->execute();
					echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

				} catch (Exception $e) {

					echo "Error al cargar el listado";
				}


			}

		public static function Listar_Clientes()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_cliente_activo();";
				$stmt = $dbconec->prepare($query);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Listar_Comprobantes()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_tiraje_activo();";
				$stmt = $dbconec->prepare($query);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Listar_Empresas()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_empresa_activa();";
				$stmt = $dbconec->prepare($query);
				$stmt->execute();
				$count = $stmt->rowCount();

				if($count > 0)
				{
					return $stmt->fetchAll();
				}


				$dbconec = null;
			} catch (Exception $e) {

				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		/**
		 * Registra una venta completa usando una sola conexion y transaccion.
		 *
		 * Este flujo evita los SELECT MAX(idventa) de los procedimientos
		 * historicos y devuelve el id exacto generado por MySQL.
		 */
		public static function Registrar_Venta_Completa(array $venta, array $detalles)
		{
			$dbconec = Conexion::Conectar();
			$lockAdquirido = false;

			try {
				if (!$dbconec instanceof PDO) {
					throw new RuntimeException('No fue posible conectar con la base de datos');
				}

				$stmtLock = $dbconec->query("SELECT GET_LOCK('tpv20_registrar_venta', 10)");
				$lockAdquirido = ((int) $stmtLock->fetchColumn() === 1);
				if (!$lockAdquirido) {
					throw new RuntimeException('La caja esta ocupada procesando otra venta');
				}

				$dbconec->beginTransaction();

				$stmtTiraje = $dbconec->prepare(
					'SELECT t.idtiraje, t.hasta, t.disponibles, c.nombre_comprobante
					   FROM tiraje_comprobante t
					   JOIN comprobante c ON c.idcomprobante = t.idcomprobante
					  WHERE t.idcomprobante = :idcomprobante AND c.estado = 1
					  FOR UPDATE'
				);
				$stmtTiraje->execute([':idcomprobante' => $venta['tipo_comprobante']]);
				$tiraje = $stmtTiraje->fetch(PDO::FETCH_ASSOC);

				if (!$tiraje || (int) $tiraje['disponibles'] <= 0) {
					throw new RuntimeException('No hay comprobantes disponibles para esta venta');
				}
				if ($venta['modo_facturacion'] === 'FEL' && strtoupper(trim((string) $tiraje['nombre_comprobante'])) !== 'FACTURA') {
					throw new RuntimeException('Una venta FEL requiere seleccionar el comprobante FACTURA');
				}

				$numeroComprobante = ((int) $tiraje['hasta'] - (int) $tiraje['disponibles']) + 1;
				$idcliente = !empty($venta['idcliente']) ? (int) $venta['idcliente'] : null;

				$stmtVenta = $dbconec->prepare(
					'INSERT INTO venta (
						fecha_venta, tipo_pago, numero_comprobante, tipo_comprobante,
						modo_facturacion, fel_estado, sumas, iva, exento, retenido,
						descuento, total, sonletras, pago_efectivo, pago_tarjeta,
						numero_tarjeta, tarjeta_habiente, cambio, estado,
						idcliente, idusuario
					) VALUES (
						NOW(), :tipo_pago, :numero_comprobante, :tipo_comprobante,
						:modo_facturacion, :fel_estado, :sumas, :iva, :exento,
						:retenido, :descuento, :total, :sonletras, :pago_efectivo,
						:pago_tarjeta, :numero_tarjeta, :tarjeta_habiente, :cambio,
						:estado, :idcliente, :idusuario
					)'
				);
				$stmtVenta->execute([
					':tipo_pago' => $venta['tipo_pago'],
					':numero_comprobante' => $numeroComprobante,
					':tipo_comprobante' => $venta['tipo_comprobante'],
					':modo_facturacion' => $venta['modo_facturacion'],
					':fel_estado' => $venta['modo_facturacion'] === 'FEL' ? 'PENDIENTE' : 'NO_APLICA',
					':sumas' => $venta['sumas'],
					':iva' => $venta['iva'],
					':exento' => $venta['exento'],
					':retenido' => $venta['retenido'],
					':descuento' => $venta['descuento'],
					':total' => $venta['total'],
					':sonletras' => $venta['sonletras'],
					':pago_efectivo' => $venta['estado'] === 1 ? $venta['pago_efectivo'] : 0,
					':pago_tarjeta' => $venta['estado'] === 1 ? $venta['pago_tarjeta'] : 0,
					':numero_tarjeta' => $venta['estado'] === 1 ? $venta['numero_tarjeta'] : null,
					':tarjeta_habiente' => $venta['estado'] === 1 ? $venta['tarjeta_habiente'] : null,
					':cambio' => $venta['estado'] === 1 ? $venta['cambio'] : 0,
					':estado' => $venta['estado'],
					':idcliente' => $idcliente,
					':idusuario' => $venta['idusuario'],
				]);

				$idventa = (int) $dbconec->lastInsertId();
				if ($idventa <= 0) {
					throw new RuntimeException('MySQL no devolvio el identificador de la venta');
				}

				$stmtTirajeUpdate = $dbconec->prepare(
					'UPDATE tiraje_comprobante
					    SET disponibles = disponibles - 1
					  WHERE idtiraje = :idtiraje AND disponibles > 0'
				);
				$stmtTirajeUpdate->execute([':idtiraje' => $tiraje['idtiraje']]);

				if ($venta['estado'] === 1 && in_array($venta['tipo_pago'], ['EFECTIVO', 'EFECTIVO Y TARJETA'], true)) {
					$stmtCaja = $dbconec->query(
						'SELECT idcaja FROM caja WHERE DATE(fecha_apertura) = CURDATE() AND estado = 1 FOR UPDATE'
					);
					$idcaja = $stmtCaja->fetchColumn();
					if (!$idcaja) {
						throw new RuntimeException('Debe abrir la caja antes de registrar la venta');
					}

					$montoCaja = $venta['tipo_pago'] === 'EFECTIVO'
						? $venta['total']
						: $venta['pago_efectivo'];
					$descripcion = 'POR VENTA ' . trim($tiraje['nombre_comprobante']) . ' # ' . $numeroComprobante;
					$stmtMovimiento = $dbconec->prepare(
						'INSERT INTO caja_movimiento
						 (idcaja, tipo_movimiento, monto_movimiento, descripcion_movimiento, fecha_movimiento)
						 VALUES (:idcaja, 1, :monto, :descripcion, CURDATE())'
					);
					$stmtMovimiento->execute([
						':idcaja' => $idcaja,
						':monto' => $montoCaja,
						':descripcion' => $descripcion,
					]);
				}

				if ($venta['estado'] === 2) {
					if (!$idcliente) {
						throw new RuntimeException('Una venta al credito requiere un cliente');
					}
					$stmtNumeroVenta = $dbconec->prepare('SELECT numero_venta FROM venta WHERE idventa = :idventa');
					$stmtNumeroVenta->execute([':idventa' => $idventa]);
					$numeroVenta = (string) $stmtNumeroVenta->fetchColumn();
					$stmtCredito = $dbconec->prepare(
						'INSERT INTO credito
						 (idventa, nombre_credito, fecha_credito, monto_credito,
						  monto_abonado, monto_restante, idcliente)
						 VALUES (:idventa, :nombre, NOW(), :monto, 0.00, :restante, :idcliente)'
					);
					$stmtCredito->execute([
						':idventa' => $idventa,
						':nombre' => 'POR VENTA # ' . $numeroVenta,
						':monto' => $venta['total'],
						':restante' => $venta['total'],
						':idcliente' => $idcliente,
					]);
				}

				foreach ($detalles as $detalle) {
					self::insertarDetalleSeguro($dbconec, $idventa, $numeroComprobante, $tiraje['nombre_comprobante'], $detalle);
				}

				if ($venta['modo_facturacion'] === 'FEL') {
					$stmtConfigFel = $dbconec->query(
						"SELECT fc.idfelconfiguracion
						   FROM fel_configuracion fc
						   JOIN parametro p ON p.idparametro = fc.idparametro
						  WHERE fc.proveedor = 'ECOFACTURA' AND fc.activo = 1
						    AND p.fel_habilitado = 1
						  ORDER BY fc.idfelconfiguracion DESC LIMIT 1 FOR UPDATE"
					);
					$idConfigFel = $stmtConfigFel->fetchColumn();
					if (!$idConfigFel) {
						throw new RuntimeException('FEL no tiene una configuracion activa');
					}

					$requestId = self::generarUuidV4();
					// Ecofactura define TrnNum como xsd:integer. El id de venta es
					// monotónico y único, por lo que también sirve como correlativo FEL.
					$numeroTransaccion = (string) $idventa;
					$stmtDocumentoFel = $dbconec->prepare(
						"INSERT INTO fel_documento
						 (idventa, idfelconfiguracion, proveedor, tipo_documento,
						  request_id, numero_transaccion, estado, fecha_creacion)
						 VALUES (:idventa, :config, 'ECOFACTURA', 'FACT',
						  :request_id, :transaccion, 'PENDIENTE', NOW())"
					);
					$stmtDocumentoFel->execute([
						':idventa' => $idventa,
						':config' => $idConfigFel,
						':request_id' => $requestId,
						':transaccion' => $numeroTransaccion,
					]);
				}

				$dbconec->commit();
				$dbconec->query("SELECT RELEASE_LOCK('tpv20_registrar_venta')");

				return [
					'status' => 'success',
					'message' => 'Venta registrada correctamente',
					'idventa' => $idventa,
					'numero_comprobante' => $numeroComprobante,
					'fel_estado' => $venta['modo_facturacion'] === 'FEL' ? 'PENDIENTE' : 'NO_APLICA',
				];
			} catch (Throwable $e) {
				if ($dbconec instanceof PDO && $dbconec->inTransaction()) {
					$dbconec->rollBack();
				}
				if ($lockAdquirido && $dbconec instanceof PDO) {
					$dbconec->query("SELECT RELEASE_LOCK('tpv20_registrar_venta')");
				}
				error_log('ERROR REGISTRANDO VENTA: ' . $e->getMessage());
				return [
					'status' => 'error',
					'message' => $e instanceof RuntimeException
						? $e->getMessage()
						: 'No fue posible registrar la venta',
				];
			}
		}

		private static function generarUuidV4(): string
		{
			$bytes = random_bytes(16);
			$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
			$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
			$hex = bin2hex($bytes);
			return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-'
				. substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-'
				. substr($hex, 20);
		}

		private static function insertarDetalleSeguro(PDO $dbconec, int $idventa, int $numeroComprobante, string $comprobante, array $detalle): void
		{
			$stmtProducto = $dbconec->prepare(
				'SELECT idproducto, nombre_producto, precio_compra, stock, inventariable, perecedero
				   FROM producto WHERE idproducto = :idproducto AND estado = 1 FOR UPDATE'
			);
			$stmtProducto->execute([':idproducto' => $detalle['idproducto']]);
			$producto = $stmtProducto->fetch(PDO::FETCH_ASSOC);
			if (!$producto) {
				throw new RuntimeException('Uno de los productos ya no esta disponible');
			}

			$cantidad = (float) $detalle['cantidad'];
			if ($cantidad <= 0) {
				throw new RuntimeException('La cantidad de un producto no es valida');
			}
			$inventariable = (int) $producto['inventariable'] === 1;
			if ($inventariable && (float) $producto['stock'] < $cantidad) {
				throw new RuntimeException('Stock insuficiente para ' . $producto['nombre_producto']);
			}

			$fechaVence = $detalle['fecha_vence'] ?: null;
			if ($fechaVence === '2000-01-01') {
				$fechaVence = null;
			}

			if ($inventariable && (int) $producto['perecedero'] === 1 && $fechaVence) {
				$stmtPerecedero = $dbconec->prepare(
					'SELECT cantidad_perecedero FROM perecedero
					  WHERE idproducto = :idproducto AND fecha_vencimiento = :fecha AND estado = 1
					  FOR UPDATE'
				);
				$stmtPerecedero->execute([':idproducto' => $detalle['idproducto'], ':fecha' => $fechaVence]);
				$cantidadLote = $stmtPerecedero->fetchColumn();
				if ($cantidadLote === false || (float) $cantidadLote < $cantidad) {
					throw new RuntimeException('Existencia insuficiente en el lote de ' . $producto['nombre_producto']);
				}
			}

			$stmtDetalle = $dbconec->prepare(
				'INSERT INTO detalleventa
				 (idventa, idproducto, cantidad, precio_unitario, fecha_vence, exento, descuento, importe)
				 VALUES (:idventa, :idproducto, :cantidad, :precio, :fecha, :exento, :descuento, :importe)'
			);
			$stmtDetalle->execute([
				':idventa' => $idventa,
				':idproducto' => $detalle['idproducto'],
				':cantidad' => $detalle['cantidad'],
				':precio' => $detalle['precio_unitario'],
				':fecha' => $fechaVence,
				':exento' => $detalle['exento'],
				':descuento' => $detalle['descuento'],
				':importe' => $detalle['importe'],
			]);

			if (!$inventariable) {
				return;
			}

			$costo = round($cantidad * (float) $producto['precio_compra'], 2);
			$descripcion = 'POR VENTA ' . trim($comprobante) . ' # ' . $numeroComprobante;
			$stmtSalida = $dbconec->prepare(
				'INSERT INTO salida
				 (mes_inventario, fecha_salida, descripcion_salida, cantidad_salida,
				  precio_unitario_salida, costo_total_salida, idproducto, idventa)
				 VALUES (DATE_FORMAT(CURDATE(), \'%Y-%m\'), CURDATE(), :descripcion,
				  :cantidad, :precio_compra, :costo, :idproducto, :idventa)'
			);
			$stmtSalida->execute([
				':descripcion' => $descripcion,
				':cantidad' => $detalle['cantidad'],
				':precio_compra' => $producto['precio_compra'],
				':costo' => $costo,
				':idproducto' => $detalle['idproducto'],
				':idventa' => $idventa,
			]);

			$stmtInventario = $dbconec->prepare(
				'UPDATE inventario SET saldo_final = saldo_final - :cantidad_saldo,
				 salidas = COALESCE(salidas, 0) + :cantidad_salidas
				 WHERE idproducto = :idproducto
				   AND fecha_apertura = DATE_FORMAT(CURDATE(), \'%Y-%m-01\')
				   AND fecha_cierre = LAST_DAY(CURDATE())'
			);
			$stmtInventario->execute([
				':cantidad_saldo' => $detalle['cantidad'],
				':cantidad_salidas' => $detalle['cantidad'],
				':idproducto' => $detalle['idproducto'],
			]);

			$stmtStock = $dbconec->prepare('UPDATE producto SET stock = stock - :cantidad WHERE idproducto = :idproducto');
			$stmtStock->execute([':cantidad' => $detalle['cantidad'], ':idproducto' => $detalle['idproducto']]);

			if ((int) $producto['perecedero'] === 1 && $fechaVence) {
				$stmtLote = $dbconec->prepare(
					'UPDATE perecedero
					    SET cantidad_perecedero = cantidad_perecedero - :cantidad,
					        estado = IF(cantidad_perecedero - :cantidad_estado = 0, 2, estado)
					  WHERE idproducto = :idproducto AND fecha_vencimiento = :fecha'
				);
				$stmtLote->execute([
					':cantidad' => $detalle['cantidad'],
					':cantidad_estado' => $detalle['cantidad'],
					':idproducto' => $detalle['idproducto'],
					':fecha' => $fechaVence,
				]);
			}
		}

		public static function Insertar_Venta($tipo_pago, $tipo_comprobante,
		$sumas, $iva, $exento, $retenido, $descuento, $total, $sonletras, $pago_efectivo, $pago_tarjeta, $numero_tarjeta,
		$tarjeta_habiente, $cambio, $estado, $idcliente, $idusuario)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_insert_venta(:tipo_pago, :tipo_comprobante,
				:sumas, :iva, :exento, :retenido, :descuento, :total, :sonletras, :pago_efectivo, :pago_tarjeta, :numero_tarjeta,
				:tarjeta_habiente, :cambio, :estado, :idcliente, :idusuario)";

				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":tipo_pago",$tipo_pago);
				$stmt->bindParam(":tipo_comprobante",$tipo_comprobante);
				$stmt->bindParam(":sumas",$sumas);
				$stmt->bindParam(":iva",$iva);
				$stmt->bindParam(":exento",$exento);
				$stmt->bindParam(":retenido",$retenido);
				$stmt->bindParam(":descuento",$descuento);
				$stmt->bindParam(":total",$total);
				$stmt->bindParam(":sonletras",$sonletras);
				$stmt->bindParam(":pago_efectivo",$pago_efectivo);
				$stmt->bindParam(":pago_tarjeta",$pago_tarjeta);
				$stmt->bindParam(":numero_tarjeta",$numero_tarjeta);
				$stmt->bindParam(":tarjeta_habiente",$tarjeta_habiente);
				$stmt->bindParam(":cambio",$cambio);
				$stmt->bindParam(":estado",$estado);
				$stmt->bindParam(":idcliente",$idcliente);
				$stmt->bindParam(":idusuario",$idusuario);

				if($stmt->execute())
				{
					$count = $stmt->rowCount();
					if($count == 0){
						$data = "Duplicado";
 	   					echo json_encode($data);
					} else {
						$data = "Validado";
 	   					echo json_encode($data);
					}
				} else {

					$data = "Error";
 	   		 	 	echo json_encode($data);
				}
				$dbconec = null;
			} catch (Exception $e) {
				$data = "Error";
				echo json_encode($data);
				//echo $e;

			}

		}


		public static function Anular_Venta($idventa)
		{
			$dbconec = Conexion::Conectar();
			$response = [];
			try
			{
				$query = "CALL sp_anular_venta(:idventa)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);

				if($stmt->execute())
				{
					$response['status']  = 'success';
					$response['message'] = 'Venta Anulada Correctamente!';
				} else {

					$response['status']  = 'error';
					$response['message'] = 'No pudimos anular la Venta!';
				}
				echo json_encode($response);
				$dbconec = null;
			} catch (Exception $e) {
				$response['status']  = 'error';
				$response['message'] = 'Error de Ejecucion';
				echo json_encode($response);

			}

		}


		public static function Finalizar_Venta($idventa)
		{
			$dbconec = Conexion::Conectar();
			$response = [];
			try
			{
				$query = "CALL sp_finalizar_venta(:idventa)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idventa",$idventa);

				if($stmt->execute())
				{
					$response['status']  = 'success';
					$response['message'] = 'Venta Finalizada Correctamente!';
				} else {

					$response['status']  = 'error';
					$response['message'] = 'No pudimos finalizar la Venta!';
				}
				echo json_encode($response);
				$dbconec = null;
			} catch (Exception $e) {
				$response['status']  = 'error';
				$response['message'] = 'Error de Ejecucion';
				echo json_encode($response);

			}

		}

		public static function Insertar_DetalleVenta($idproducto, $cantidad, $precio_unitario, $exento, $descuento, $fecha_vence, $importe){

			try {

				$query = "CALL sp_insert_detalleventa(:idproducto, :cantidad, :precio_unitario, :exento, :descuento, :fecha_vence, :importe)";

				$stmt = Conexion::Conectar()->prepare($query);
		   		$stmt->bindParam(":idproducto",$idproducto);
		   		$stmt->bindParam(":cantidad",$cantidad);
		   		$stmt->bindParam(":precio_unitario",$precio_unitario);
		   		$stmt->bindParam(":exento",$exento);
		   		$stmt->bindParam(":descuento",$descuento);
		   		$stmt->bindParam(":fecha_vence",$fecha_vence);
		   		$stmt->bindParam(":importe",$importe);

				$stmt->execute();

				$dbconec = null;

			} catch (Exception $e) {

				$data = "Error";
 	   		echo json_encode($data);
				//echo $e;
			}

		}



	}


 ?>
