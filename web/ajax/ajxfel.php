<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/autoload.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id']) || (int) ($_SESSION['user_tipo'] ?? 0) !== 1) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'No tiene permisos para configurar FEL']);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Metodo no permitido');
    }
    $texto = static fn(string $campo): string => trim((string) ($_POST[$campo] ?? ''));
    $idparametro = filter_input(INPUT_POST, 'idparametro', FILTER_VALIDATE_INT);
    $ambiente = strtoupper($texto('ambiente'));
    if (!$idparametro || !in_array($ambiente, ['PRUEBAS', 'PRODUCCION'], true)) {
        throw new RuntimeException('La configuracion enviada no es valida');
    }
    foreach (['nombre_comercial', 'codigo_establecimiento', 'cliente', 'usuario', 'base_url'] as $requerido) {
        if ($texto($requerido) === '') {
            throw new RuntimeException('Complete todos los campos obligatorios');
        }
    }
    if (!filter_var($texto('base_url'), FILTER_VALIDATE_URL)) {
        throw new RuntimeException('La URL base no es valida');
    }
    if ($texto('wsdl_nit') !== '' && !filter_var($texto('wsdl_nit'), FILTER_VALIDATE_URL)) {
        throw new RuntimeException('La URL del servicio NIT no es valida');
    }
    $datos = [
        'idparametro' => (int) $idparametro,
        'nombre_comercial' => $texto('nombre_comercial'),
        'codigo_establecimiento' => $texto('codigo_establecimiento'),
        'fel_habilitado' => isset($_POST['fel_habilitado']) ? 1 : 0,
        'cliente' => $texto('cliente'), 'usuario' => $texto('usuario'),
        'clave' => $texto('clave'), 'base_url' => rtrim($texto('base_url'), '/'),
        'wsdl_nit' => $texto('wsdl_nit'), 'ambiente' => $ambiente,
        'timeout_conexion' => max(1, min(60, (int) $texto('timeout_conexion'))),
        'timeout_respuesta' => max(1, min(180, (int) $texto('timeout_respuesta'))),
        'verificar_tls' => isset($_POST['verificar_tls']) ? 1 : 0,
        'activo' => isset($_POST['activo']) ? 1 : 0,
    ];
    $resultado = (new Fel())->Guardar_Configuracion($datos);
    if ($resultado['status'] !== 'success') {
        http_response_code(422);
    }
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

