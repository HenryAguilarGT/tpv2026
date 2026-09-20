#!/usr/bin/env php
<?php

declare(strict_types=1);

use Tpv20\Setup\Bootstrap;

require __DIR__ . '/_setup.php';

try {
    $runner = setupMigrations(Bootstrap::pdo(setupConfig()));
    $count = $runner->migrate(static function (string $version): void {
        echo "Aplicada: $version", PHP_EOL;
    });
    echo $count === 0 ? "Base actualizada; no hay migraciones pendientes.\n" : "Migraciones aplicadas: $count\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
