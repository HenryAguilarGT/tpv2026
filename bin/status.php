#!/usr/bin/env php
<?php

declare(strict_types=1);

use Tpv20\Setup\Bootstrap;

require __DIR__ . '/_setup.php';

try {
    $status = setupMigrations(Bootstrap::pdo(setupConfig()))->status();
    foreach ($status as $migration) {
        printf("%-10s %s%s\n", strtoupper($migration['state']), $migration['version'],
            $migration['executed_at'] ? ' (' . $migration['executed_at'] . ')' : '');
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
