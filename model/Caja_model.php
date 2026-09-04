<?php

	require_once('Conexion.php');

	class CajaModel extends Conexion
	{
		public static function Caja_Abierta(): bool
		{
			$dbconec = Conexion::Conectar();

			if (!$dbconec instanceof PDO) {
				return false;
			}

			$stmt = $dbconec->query('SELECT EXISTS(SELECT 1 FROM caja WHERE estado = 1)');
			return (bool) $stmt->fetchColumn();
		}

		public static function Puede_Imprimir_Reporte(string $fecha): bool
		{
			$dbconec = Conexion::Conectar();

			if (!$dbconec instanceof PDO) {
				return false;
			}

			$stmt = $dbconec->prepare(
				'SELECT COUNT(*) = 1 AND SUM(estado = 1) = 0
				   FROM caja
				  WHERE DATE(fecha_apertura) = :fecha'
			);
			$stmt->execute([':fecha' => $fecha]);

			return (bool) $stmt->fetchColumn();
		}

		public static function Puede_Imprimir_Reporte_Id(int $idcaja): bool
		{
			$dbconec = Conexion::Conectar();
			$stmt = $dbconec->prepare('SELECT COUNT(*) = 1 AND MAX(estado) = 0 FROM caja WHERE idcaja = :idcaja');
			$stmt->execute([':idcaja' => $idcaja]);
			return (bool) $stmt->fetchColumn();
		}

		public static function Obtener_Caja_Reporte(int $idcaja): array
		{
			$dbconec = Conexion::Conectar();
			$stmt = $dbconec->prepare(
				'SELECT idcaja, 1 AS veces_abierta, fecha_apertura, fecha_cierre, estado, monto_apertura, monto_cierre
				 FROM caja WHERE idcaja = :idcaja LIMIT 1'
			);
			$stmt->execute([':idcaja' => $idcaja]);
			return $stmt->fetchAll();
		}

		public static function Obtener_Movimientos_Reporte(int $idcaja): array
		{
			$dbconec = Conexion::Conectar();
			$stmt = $dbconec->prepare(
				'SELECT idcaja, tipo_movimiento, monto_movimiento, descripcion_movimiento, fecha_movimiento
				 FROM caja_movimiento WHERE idcaja = :idcaja ORDER BY fecha_movimiento'
			);
			$stmt->execute([':idcaja' => $idcaja]);
			return $stmt->fetchAll();
		}

		public static function Validar_Caja()
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_validar_caja()";
				$stmt = $dbconec->prepare($query);

				if($stmt->execute())
				{
					$count = $stmt->rowCount();
					if($count == 0){
						$data = "Cerrada";
 	   					echo json_encode($data);
					} else {
						$data = "Abierta";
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

			}

		}

		public static function Listar_Datos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_datos_caja();";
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

		public static function Listar_Datos_Fecha($fecha)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_datos_caja_fecha(:fecha);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":fecha",$fecha);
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

		public static function Listar_Historico($date,$date2)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_historico_caja(:date,:date2);";
				$stmt = $dbconec->prepare($query);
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


		public static function Listar_Movimientos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_movimientos_caja();";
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

		public static function Listar_Movimientos_Fecha($fecha)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_movimientos_caja_fecha(:fecha);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":fecha",$fecha);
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

		public static function Listar_Movimientos_Detalle_Fecha($fecha)
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_movimientos_detalle_fecha(:fecha);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":fecha",$fecha);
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

		public static function Get_Movimientos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_movimientos_caja();";
				$stmt = $dbconec->prepare($query);
				$stmt->execute();
				$count = $stmt->rowCount();
				$Data = [];
				if($count > 0)
				{
					while($row=$stmt->fetch(PDO::FETCH_ASSOC)){
		  				$Data[] = $row;
					}
					echo json_encode($Data);
				}


				$dbconec = null;
			} catch (Exception $e) {
				//echo $e;
				echo '<span class="label label-danger label-block">ERROR AL CARGAR LOS DATOS, PRESIONE F5</span>';
			}
		}

		public static function Listar_Ingresos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_ingresos_caja();";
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

		public static function Listar_Devoluciones()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_devoluciones_caja();";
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


		public static function Listar_Prestamos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_prestamos_caja();";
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

		public static function Listar_Gastos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_gastos_caja();";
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


		public static function Abrir_Caja($monto)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_abrir_caja(:monto)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":monto",$monto);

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

			}

		}

		public static function Update_Caja($monto)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_update_monto_inicial(:monto)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":monto",$monto);

				if($stmt->execute()){

				$data = "Validado";
   				echo json_encode($data);

				} else {

					$data = "Error";
		   		 	echo json_encode($data);
				}

				$dbconec = null;

			} catch (Exception $e) {
				$data = "Error";
				echo json_encode($data);

			}

		}

		public static function Cerrar_Caja($monto)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_cerrar_caja(:monto)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":monto",$monto);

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

			}
		}

		public static function Cerrar_Caja_Manual($id)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_cerrar_caja_manual(:id)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":id",$id);

				if($stmt->execute())
				{
					$response['status']  = 'success';
					$response['message'] = 'Caja cerrada Correctamente!';
				} else {

					$response['status']  = 'error';
					$response['message'] = 'No pudimos cerrar la caja!';
				}
				echo json_encode($response);
				$dbconec = null;
			} catch (Exception $e) {
				$data = "Error";
				echo json_encode($data);

			}
		}

			public static function Insertar_Movimiento($tipo_movimiento,$monto,$descripcion)
			{
				$dbconec = Conexion::Conectar();
				try
				{
					$query = "CALL sp_insert_caja_movimiento(:tipo_movimiento,:monto,:descripcion)";
					$stmt = $dbconec->prepare($query);
					$stmt->bindParam(":tipo_movimiento",$tipo_movimiento);
					$stmt->bindParam(":monto",$monto);
					$stmt->bindParam(":descripcion",$descripcion);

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

				}

			}

			public static function Insertar_Caja_Venta($monto)
			{
				$dbconec = Conexion::Conectar();
				try
				{
					$query = "CALL sp_insert_caja_venta(:monto)";
					$stmt = $dbconec->prepare($query);
					$stmt->bindParam(":monto",$monto);

					$stmt->execute();

					$dbconec = null;

				} catch (Exception $e) {
					//$data = "Error";
					//echo json_encode($data);
					echo $e;
				}

			}


	}


 ?>
