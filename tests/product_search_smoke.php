<?php

declare(strict_types=1);

require_once __DIR__ . '/../model/Conexion.php';
require_once __DIR__ . '/../services/Products/Search.php';

$db = Conexion::Conectar();
// Derived fixtures keep the catalog untouched, including on legacy installations.
foreach ([true, false] as $emulate) {
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, $emulate);
    foreach (['latin1', 'utf8mb3', 'utf8mb4'] as $charset) {
        $fixture = "(SELECT CONVERT('ABC_10' USING $charset) AS codigo_interno,"
            . " CONVERT('12345' USING $charset) AS codigo_barra,"
            . " CONVERT('ACEITE SINTÉTICO 20W50' USING $charset) AS nombre_producto,"
            . " CONVERT('MÓBIL' USING $charset) AS nombre_marca,"
            . " CONVERT('GALÓN' USING $charset) AS nombre_presentacion,"
            . " CONVERT('Lubricantes' USING $charset) AS nombre_categoria) AS products";
        foreach (['' => true, 'mobil sintet galon' => true, 'galon 20w aceit' => true,
            'ABC_10' => true, '12345' => true, 'ABC%10' => false,
            'inexistente' => false, "' OR 1=1 --" => false] as $query => $expected) {
            $plan = productSearch((string) $query);
            $count = $db->prepare('SELECT COUNT(*) FROM ' . $fixture . $plan['where']);
            $count->execute($plan['parameters']);
            $statement = $db->prepare('SELECT nombre_producto FROM ' . $fixture . $plan['where']
                . ' ORDER BY ' . $plan['rank'] . 'nombre_producto LIMIT 6');
            $statement->execute(array_merge($plan['parameters'], $plan['rankParameters']));
            if (((int) $count->fetchColumn() > 0) !== $expected || (bool) $statement->fetchColumn() !== $expected) {
                throw new RuntimeException("Search regression: $charset / $query");
            }
        }
    }
}
echo "Product search: legacy encodings, native/emulated prepares, word order, accents and literal input OK\n";
