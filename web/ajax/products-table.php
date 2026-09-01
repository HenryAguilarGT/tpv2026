<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesion expirada']);
    exit;
}

require_once __DIR__ . '/../../model/Conexion.php';

function html(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jsArgument(mixed $value): string
{
    return htmlspecialchars(
        json_encode((string) ($value ?? ''), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function stockLabel(array $product): string
{
    if ((int) $product['inventariable'] !== 1) {
        return '<span class="label label-primary label-rounded"><span class="text-bold">SERVICIO</span></span>';
    }

    $stock = (float) $product['stock'];
    $minimum = (float) $product['stock_min'];

    if ($stock === 0.0) {
        return '<span class="label label-danger label-rounded"><span class="text-bold">AGOTADO</span></span>';
    }
    if ($stock < $minimum) {
        return '<span class="label label-warning label-rounded"><span class="text-bold">POR AGOTARSE</span></span>';
    }
    if ($stock === $minimum) {
        return '<span class="label label-info label-rounded"><span class="text-bold">EN MINIMO</span></span>';
    }

    return html($product['stock']);
}

function productAction(array $product, string $action, string $label, string $icon): string
{
    $arguments = [
        $action,
        $product['idproducto'], $product['codigo_interno'], $product['codigo_barra'],
        $product['nombre_producto'], $product['precio_compra'], $product['precio_venta'],
        $product['precio_venta_mayoreo'], $product['precio_venta_3'], $product['stock'],
        $product['stock_min'], $product['idcategoria'], $product['idmarca'],
        $product['idpresentacion'], $product['estado'], $product['exento'],
        $product['inventariable'], $product['perecedero'],
    ];

    return '<li><a href="javascript:;" data-toggle="modal" data-target="#modal_iconified" onclick="openProducto(' .
        implode(',', array_map('jsArgument', $arguments)) . ')"><i class="' . $icon . '"></i> ' . $label . '</a></li>';
}

function actions(array $product, bool $isAdmin): string
{
    $items = '';
    if ($isAdmin) {
        $items .= productAction($product, 'editar', 'Editar', 'icon-pencil6');
    }

    $items .= '<li><a href="javascript:;" data-toggle="modal" data-target="#modal_iconified_barcode" onclick="openBarcode(' .
        implode(',', array_map('jsArgument', [
            $product['codigo_barra'], $product['codigo_interno'],
            $product['nombre_producto'], $product['idproducto'],
        ])) . ')"><i class="icon-barcode2"></i> Codigo de Barra</a></li>';
    $items .= productAction($product, 'ver', 'Ver', 'icon-eye8');

    return '<ul class="icons-list"><li class="dropdown"><a href="#" class="dropdown-toggle" data-toggle="dropdown">' .
        '<i class="icon-menu9"></i></a><ul class="dropdown-menu dropdown-menu-right">' . $items . '</ul></li></ul>';
}

try {
    $db = Conexion::Conectar();
    $draw = max(0, (int) ($_GET['draw'] ?? 0));
    $start = max(0, (int) ($_GET['start'] ?? 0));
    $length = min(100, max(10, (int) ($_GET['length'] ?? 50)));
    $search = trim((string) ($_GET['search']['value'] ?? ''));
    $isAdmin = (int) ($_SESSION['user_tipo'] ?? 0) === 1;

    $columns = $isAdmin
        ? ['codigo_interno', 'nombre_producto', 'nombre_marca', 'nombre_presentacion', 'stock_min', 'stock', 'precio_compra', 'precio_venta', 'precio_venta_mayoreo', 'precio_venta_3']
        : ['codigo_interno', 'nombre_producto', 'nombre_marca', 'nombre_presentacion', 'stock_min', 'stock', 'precio_venta', 'precio_venta_mayoreo', 'precio_venta_3'];
    $orderIndex = (int) ($_GET['order'][0]['column'] ?? 0);
    $orderColumn = $columns[$orderIndex] ?? 'codigo_interno';
    $orderDirection = strtolower((string) ($_GET['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

    $total = (int) $db->query('SELECT COUNT(*) FROM view_productos')->fetchColumn();
    $where = '';
    $parameters = [];

    if ($search !== '') {
        $where = ' WHERE codigo_interno LIKE :search OR codigo_barra LIKE :search OR nombre_producto LIKE :search'
            . ' OR nombre_marca LIKE :search OR nombre_presentacion LIKE :search OR nombre_categoria LIKE :search';
        $parameters[':search'] = '%' . $search . '%';
    }

    if ($where === '') {
        $filtered = $total;
    } else {
        $countStatement = $db->prepare('SELECT COUNT(*) FROM view_productos' . $where);
        $countStatement->execute($parameters);
        $filtered = (int) $countStatement->fetchColumn();
    }

    $statement = $db->prepare('SELECT * FROM view_productos' . $where .
        " ORDER BY `$orderColumn` $orderDirection LIMIT :offset, :limit");
    foreach ($parameters as $name => $value) {
        $statement->bindValue($name, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':offset', $start, PDO::PARAM_INT);
    $statement->bindValue(':limit', $length, PDO::PARAM_INT);
    $statement->execute();

    $data = [];
    foreach ($statement->fetchAll() as $product) {
        $code = $product['codigo_barra'] !== '' ? $product['codigo_barra'] : $product['codigo_interno'];
        $row = [
            html($code), html($product['nombre_producto']), html($product['nombre_marca']),
            html($product['nombre_presentacion']), html($product['stock_min']), stockLabel($product),
        ];
        if ($isAdmin) {
            $row[] = html($product['precio_compra']);
        }
        $row[] = html($product['precio_venta']);
        $row[] = html($product['precio_venta_mayoreo']);
        $row[] = html($product['precio_venta_3']);
        $row[] = actions($product, $isAdmin);
        $data[] = $row;
    }

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('Product table failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar el listado de productos']);
}
