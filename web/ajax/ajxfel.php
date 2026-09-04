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
    if ($ambiente === 'PRODUCCION' && isset($_POST['activo']) && getenv('FEL_ALLOW_PRODUCTION') !== '1') {
        throw new RuntimeException('Produccion permanece bloqueada hasta finalizar el sandbox');
    }
    foreach (['cliente', 'usuario', 'base_url'] as $requerido) {
        if ($texto($requerido) === '') {
            throw new RuntimeException('Complete todos los campos obligatorios');
        }
    }
    if (!filter_var($texto('base_url'), FILTER_VALIDATE_URL)) {
        throw new RuntimeException('La URL base no es valida');
    }
    $activo = isset($_POST['activo']) ? 1 : 0;
    $datos = [
        'idparametro' => (int) $idparametro,
        'fel_habilitado' => $activo,
        'cliente' => $texto('cliente'), 'usuario' => $texto('usuario'),
        'clave' => $texto('clave'), 'base_url' => rtrim($texto('base_url'), '/'),
        'wsdl_nit' => '', 'ambiente' => $ambiente,
        'timeout_conexion' => 10,
        'timeout_respuesta' => 60,
        'verificar_tls' => 1,
        'activo' => $activo,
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
