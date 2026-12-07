<?php

declare(strict_types=1);

/** Bounded, literal word matching shared by product count and page queries. */
function productSearch(string $query): array
{
    // Keep Unicode truncation independent of the optional mbstring extension.
    preg_match('/^.{0,200}/us', trim($query), $bounded);
    $query = $bounded[0] ?? '';
    $tokens = array_slice(array_values(array_unique(preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [])), 0, 12);
    $columns = ['codigo_interno', 'codigo_barra', 'nombre_producto', 'nombre_marca', 'nombre_presentacion', 'nombre_categoria'];
    $parameters = [];
    $groups = [];
    $escape = static fn(string $value): string => strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);
    foreach ($tokens as $index => $token) {
        $matches = [];
        foreach ($columns as $columnIndex => $column) {
            $key = ':word_' . $index . '_' . $columnIndex;
            $matches[] = "CONVERT(`$column` USING utf8mb4) COLLATE utf8mb4_general_ci LIKE $key ESCAPE '!'";
            $parameters[$key] = '%' . $escape($token) . '%';
        }
        $groups[] = '(' . implode(' OR ', $matches) . ')';
    }
    $rankParameters = [];
    $rank = '';
    if ($tokens) {
        $rank = 'CASE WHEN CONVERT(codigo_barra USING utf8mb4) COLLATE utf8mb4_general_ci = :exact_bar OR CONVERT(codigo_interno USING utf8mb4) COLLATE utf8mb4_general_ci = :exact_internal THEN 0'
            . ' WHEN CONVERT(nombre_producto USING utf8mb4) COLLATE utf8mb4_general_ci = :exact_name THEN 1'
            . " WHEN CONVERT(nombre_producto USING utf8mb4) COLLATE utf8mb4_general_ci LIKE :prefix ESCAPE '!' THEN 2"
            . " WHEN CONVERT(nombre_producto USING utf8mb4) COLLATE utf8mb4_general_ci LIKE :phrase ESCAPE '!' THEN 3 ELSE 4 END, ";
        $rankParameters = [':exact_bar' => $query, ':exact_internal' => $query, ':exact_name' => $query,
            ':prefix' => $escape($query) . '%', ':phrase' => '%' . $escape($query) . '%'];
    }
    return ['where' => $groups ? ' WHERE ' . implode(' AND ', $groups) : '',
        'parameters' => $parameters, 'rank' => $rank, 'rankParameters' => $rankParameters];
}
