<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['results' => []]);
    exit;
}

require_once __DIR__ . '/../../model/Conexion.php';

try {
    $search = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($search) < 2) {
        echo json_encode(['results' => []]);
        exit;
    }

    $statement = Conexion::Conectar()->prepare(
        'SELECT idproducto AS id, CONCAT(COALESCE(NULLIF(codigo_barra, ""), codigo_interno), " - ", nombre_producto) AS text'
        . ' FROM view_productos'
        . ' WHERE codigo_barra LIKE :search OR codigo_interno LIKE :search OR nombre_producto LIKE :search'
        . ' ORDER BY nombre_producto ASC LIMIT 20'
    );
    $statement->execute([':search' => '%' . $search . '%']);

    echo json_encode(['results' => $statement->fetchAll()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('Product search failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['results' => []]);
}
