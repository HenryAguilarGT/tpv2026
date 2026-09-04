<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['valid' => false, 'error_code' => 'SESSION_EXPIRED', 'error_message' => 'La sesion ha expirado']);
    exit;
}

try {
    require_once __DIR__ . '/../../model/Conexion.php';
    require_once __DIR__ . '/../../services/Fel/bootstrap.php';
    require_once __DIR__ . '/../../config/encrypter.php';
    $nit = trim((string) ($_REQUEST['nit'] ?? ''));
    if ($nit === '') throw new RuntimeException('Ingrese un NIT');
    if (strtoupper($nit) === 'CF') {
        $db = Conexion::Conectar();
        $stmt = $db->query("SELECT idcliente, numero_nit, nombre_cliente FROM cliente
            WHERE estado = 1 AND (UPPER(TRIM(numero_nit)) = 'CF' OR nombre_cliente LIKE '%CONSUMIDOR FINAL%')
            ORDER BY idcliente ASC LIMIT 1");
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cliente) throw new RuntimeException('No existe el cliente local CONSUMIDOR FINAL');
        echo json_encode(['valid' => true, 'nit' => (string) $cliente['numero_nit'],
            'name' => (string) $cliente['nombre_cliente'], 'idcliente' => (int) $cliente['idcliente']]);
        exit;
    }
    $db = Conexion::Conectar();
    $config = (new \Tpv20\Fel\FelConfigurationRepository($db))->findActive();
    if (!$config) throw new RuntimeException('FEL no tiene una configuracion activa');
    $config['clave'] = decrypt((string) $config['clave_cifrada']);
    unset($config['clave_cifrada']);
    $result = (new \Tpv20\Fel\EcofacturaGateway($config))->validateNit($nit);
    if (!$result['valid']) http_response_code(422);

	// Ecofactura valida el NIT, pero no siempre devuelve los datos del receptor.
	// Si ya existe localmente, conservar sus datos y seleccionarlo sin pedirlos otra vez.
	if ($result['valid'] && $_SERVER['REQUEST_METHOD'] === 'GET') {
		$nitNormalizado = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($result['nit'] ?? $nit)));
		$stmt = $db->prepare(
			"SELECT idcliente, numero_nit, nombre_cliente, direccion_cliente
			   FROM cliente
			  WHERE UPPER(REPLACE(REPLACE(TRIM(numero_nit), '-', ''), ' ', '')) = :nit
			    AND estado = 1
			  ORDER BY idcliente ASC LIMIT 1"
		);
		$stmt->execute([':nit' => $nitNormalizado]);
		$clienteLocal = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($clienteLocal) {
			$result['idcliente'] = (int) $clienteLocal['idcliente'];
			$result['nit'] = (string) $clienteLocal['numero_nit'];
			$result['name'] = (string) $clienteLocal['nombre_cliente'];
			$result['address'] = (string) ($clienteLocal['direccion_cliente'] ?? '');
			$result['message'] = 'NIT valido. Cliente existente seleccionado.';
		}
	}

    if ($result['valid'] && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['guardar'] ?? '') === '1') {
        require_once __DIR__ . '/../../model/Cliente_model.php';
        $nombre = trim((string) ($_POST['nombre'] ?? ($result['name'] ?? '')));
        $direccion = trim((string) ($_POST['direccion'] ?? ''));
        $cliente = ClienteModel::Resolver_Cliente_Fel((string) $result['nit'], $nombre, $direccion);
        $result['idcliente'] = $cliente['idcliente'];
        $result['nit'] = $cliente['nit'];
        $result['name'] = $cliente['nombre'];
		$result['address'] = $direccion;
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['valid' => false, 'error_code' => 'LOCAL_ERROR', 'error_message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
