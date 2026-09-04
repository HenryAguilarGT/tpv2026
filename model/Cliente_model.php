<?php

	require_once('Conexion.php');

	class ClienteModel extends Conexion
	{
		public static function Listar_Clientes()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_Cliente();";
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

		public static function Listar_Clientes_Activos()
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

		public static function Listar_Clientes_Inactivos()
		{
			$dbconec = Conexion::Conectar();

			try
			{
				$query = "CALL sp_view_cliente_inactivo();";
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

		public static function Ver_Limite_Credito($idcliente){

			$dbconec = Conexion::Conectar();
			try {

				$query = "CALL sp_view_limite_credito(:idcliente)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idcliente",$idcliente);
				$stmt->execute();
				$Data = [];

				while($row=$stmt->fetch(PDO::FETCH_ASSOC)){
						$Data[] = $row;
				}

				// header('Content-type: application/json');
				 echo json_encode($Data);

			} catch (Exception $e) {

				echo "Error al cargar el listado";
			}

		}


		public static function Insertar_Cliente($nombre_cliente, $numero_nit, $numero_nrc, $direccion,
		$numero_telefono, $email, $giro, $limite_credito)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_insert_cliente(:nombre_cliente, :numero_nit, :numero_nrc,
				:direccion, :numero_telefono, :email, :giro, :limite_credito)";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":nombre_cliente",$nombre_cliente);
				$stmt->bindParam(":numero_nit",$numero_nit);
				$stmt->bindParam(":numero_nrc",$numero_nrc);
				$stmt->bindParam(":direccion",$direccion);
				$stmt->bindParam(":numero_telefono",$numero_telefono);
				$stmt->bindParam(":email",$email);
				$stmt->bindParam(":giro",$giro);
				$stmt->bindParam(":limite_credito",$limite_credito);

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

		public static function Resolver_Cliente_Fel(string $numeroNit, string $nombreCliente, string $direccion = ''): array
		{
			$dbconec = Conexion::Conectar();
			$nit = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $numeroNit));
			$nombre = trim((string) preg_replace('/\s+/', ' ', $nombreCliente));
			$direccion = trim((string) preg_replace('/\s+/', ' ', $direccion));
			if ($direccion === '') $direccion = 'CIUDAD DE GUATEMALA';
			if ($nit === '' || $nombre === '') {
				throw new RuntimeException('Ecofactura no devolvio datos suficientes del cliente');
			}

			// MySQL/MariaDB limita los nombres usados por GET_LOCK a 64 caracteres.
			$lockName = 'tpv20_fel_' . substr(hash('sha256', $nit), 0, 48);
			$locked = false;
			try {
				$stmtLock = $dbconec->prepare('SELECT GET_LOCK(:lock_name, 5)');
				$stmtLock->execute([':lock_name' => $lockName]);
				$locked = (int) $stmtLock->fetchColumn() === 1;
				if (!$locked) {
					throw new RuntimeException('No fue posible reservar el registro del cliente; intente nuevamente');
				}

				$dbconec->beginTransaction();
				$stmt = $dbconec->prepare(
					"SELECT idcliente FROM cliente
					 WHERE UPPER(REPLACE(REPLACE(TRIM(numero_nit), '-', ''), ' ', '')) = :nit
					 ORDER BY estado DESC, idcliente ASC LIMIT 1 FOR UPDATE"
				);
				$stmt->execute([':nit' => $nit]);
				$idcliente = $stmt->fetchColumn();

				if ($idcliente) {
					$stmt = $dbconec->prepare(
						'UPDATE cliente SET nombre_cliente = :nombre, numero_nit = :nit,
						 direccion_cliente = :direccion, estado = 1 WHERE idcliente = :idcliente'
					);
					$stmt->execute([':nombre' => $nombre, ':nit' => $nit, ':direccion' => $direccion, ':idcliente' => $idcliente]);
				} else {
					$stmt = $dbconec->prepare(
						"INSERT INTO cliente
						 (nombre_cliente, numero_nit, numero_nrc, direccion_cliente, numero_telefono, email, giro, limite_credito, estado)
						 VALUES (:nombre, :nit, '', :direccion, '', '', '', 0.00, 1)"
					);
					$stmt->execute([':nombre' => $nombre, ':nit' => $nit, ':direccion' => $direccion]);
					$idcliente = (int) $dbconec->lastInsertId();
				}

				$dbconec->commit();
				return ['idcliente' => (int) $idcliente, 'nit' => $nit, 'nombre' => $nombre];
			} catch (Throwable $e) {
				if ($dbconec->inTransaction()) {
					$dbconec->rollBack();
				}
				throw $e;
			} finally {
				if ($locked) {
					$stmtUnlock = $dbconec->prepare('SELECT RELEASE_LOCK(:lock_name)');
					$stmtUnlock->execute([':lock_name' => $lockName]);
				}
			}
		}

		public static function Editar_Cliente($idcliente, $nombre_cliente, $numero_nit, $numero_nrc, $direccion,
		$numero_telefono, $email, $giro, $limite_credito, $estado)
		{
			$dbconec = Conexion::Conectar();
			try
			{
				$query = "CALL sp_update_cliente(:idcliente, :nombre_cliente, :numero_nit, :numero_nrc,
				:direccion, :numero_telefono, :email, :giro, :limite_credito, :estado);";
				$stmt = $dbconec->prepare($query);
				$stmt->bindParam(":idcliente",$idcliente);
				$stmt->bindParam(":nombre_cliente",$nombre_cliente);
				$stmt->bindParam(":numero_nit",$numero_nit);
				$stmt->bindParam(":numero_nrc",$numero_nrc);
				$stmt->bindParam(":direccion",$direccion);
				$stmt->bindParam(":numero_telefono",$numero_telefono);
				$stmt->bindParam(":email",$email);
				$stmt->bindParam(":giro",$giro);
				$stmt->bindParam(":limite_credito",$limite_credito);
				$stmt->bindParam(":estado",$estado);


				if($stmt->execute())
				{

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

	}


 ?>
