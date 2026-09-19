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

function kardexHtml(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    $db = Conexion::Conectar();
    $draw = max(0, (int) ($_GET['draw'] ?? 0));
    $start = max(0, (int) ($_GET['start'] ?? 0));
    $length = min(100, max(10, (int) ($_GET['length'] ?? 50)));
    $search = trim((string) ($_GET['search']['value'] ?? ''));
    $monthInput = trim((string) ($_GET['mes'] ?? ''));

    $month = (new DateTimeImmutable('first day of this month'))->format('Y-m');
    if ($monthInput !== '') {
        $parsedMonth = DateTimeImmutable::createFromFormat('!m/Y', $monthInput);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsedMonth === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException('Mes invalido');
        }
        $month = $parsedMonth->format('Y-m');
    }

    $columns = ['i.idproducto', 'p.nombre_producto', 'm.nombre_marca', 'i.saldo_inicial', 'i.entradas', 'i.salidas', 'i.saldo_final'];
    $orderIndex = (int) ($_GET['order'][0]['column'] ?? 0);
    $orderColumn = $columns[$orderIndex] ?? 'i.idproducto';
    $orderDirection = strtolower((string) ($_GET['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

    $from = ' FROM inventario i'
        . ' INNER JOIN producto p ON p.idproducto = i.idproducto'
        . ' INNER JOIN presentacion pr ON pr.idpresentacion = p.idpresentacion'
        . ' LEFT JOIN marca m ON m.idmarca = p.idmarca';
    $where = ' WHERE i.mes_inventario = :month';
    $parameters = [':month' => $month];

    $totalStatement = $db->prepare('SELECT COUNT(*) FROM inventario WHERE mes_inventario = :month');
    $totalStatement->execute([':month' => $month]);
    $total = (int) $totalStatement->fetchColumn();

    if ($search !== '') {
        $where .= ' AND (CAST(i.idproducto AS CHAR) LIKE :search OR p.nombre_producto LIKE :search'
            . ' OR m.nombre_marca LIKE :search OR pr.siglas LIKE :search)';
        $parameters[':search'] = '%' . $search . '%';
    }

    if ($search === '') {
        $filtered = $total;
    } else {
        $countStatement = $db->prepare('SELECT COUNT(*)' . $from . $where);
        $countStatement->execute($parameters);
        $filtered = (int) $countStatement->fetchColumn();
    }

    $sql = 'SELECT i.idproducto, CONCAT(p.nombre_producto, "  ", pr.siglas) AS producto,'
        . ' m.nombre_marca, i.saldo_inicial, COALESCE(i.entradas, 0.00) AS entradas,'
        . ' COALESCE(i.salidas, 0.00) AS salidas, i.saldo_final'
        . $from . $where . " ORDER BY $orderColumn $orderDirection LIMIT :offset, :limit";
    $statement = $db->prepare($sql);
    foreach ($parameters as $name => $value) {
        $statement->bindValue($name, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':offset', $start, PDO::PARAM_INT);
    $statement->bindValue(':limit', $length, PDO::PARAM_INT);
    $statement->execute();

    $data = [];
    foreach ($statement->fetchAll() as $row) {
        $data[] = [
            kardexHtml($row['idproducto']), kardexHtml($row['producto']), kardexHtml($row['nombre_marca']),
            kardexHtml($row['saldo_inicial']), kardexHtml($row['entradas']),
            kardexHtml($row['salidas']), kardexHtml($row['saldo_final']),
        ];
    }

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Kardex table failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar el Kardex']);
}
