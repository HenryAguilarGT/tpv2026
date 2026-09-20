#!/usr/bin/env php
<?php

declare(strict_types=1);

use Tpv20\Setup\Bootstrap;
use Tpv20\Setup\SqlImporter;

require __DIR__ . '/_setup.php';

$options = getopt('', [
    'host::', 'port::', 'database::', 'user::', 'password::', 'timezone::', 'env-file::',
    'admin-user::', 'admin-password::', 'force',
]);
$config = setupConfig([
    'host' => $options['host'] ?? null,
    'port' => $options['port'] ?? null,
    'name' => $options['database'] ?? null,
    'user' => $options['user'] ?? null,
    'pass' => $options['password'] ?? null,
    'timezone' => $options['timezone'] ?? null,
]);

try {
    Bootstrap::validateDatabaseName($config['name']);
    $server = Bootstrap::pdo($config, false);
    $database = '`' . $config['name'] . '`';
    // The legacy routines compare parameters against utf8mb4_general_ci columns.
    $server->exec("CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $pdo = Bootstrap::pdo($config);

    $tableCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($config['name'])
    )->fetchColumn();
    if ($tableCount > 0 && !isset($options['force'])) {
        throw new RuntimeException('La base no está vacía. Use bin/migrate.php o --force bajo su responsabilidad.');
    }

    if ($tableCount === 0) {
        echo "Importando esquema base...\n";
        $statements = (new SqlImporter($pdo))->import(TPV_ROOT . '/mayotu19_collishop -2.sql');
        echo "Sentencias importadas: $statements\n";
        // A fresh connection clears result sets left by legacy routines in the dump.
        $pdo = Bootstrap::pdo($config);
    }

    $runner = setupMigrations($pdo);
    $migrations = $runner->migrate(static function (string $version): void {
        echo "Aplicada: $version", PHP_EOL;
    });
    $envPath = isset($options['env-file']) ? (string) $options['env-file'] : TPV_ROOT . '/config/database.local.php';
    Bootstrap::writeEnv($envPath, $config);

    $adminUser = (string) ($options['admin-user'] ?? 'admin');
    $adminPassword = (string) ($options['admin-password'] ?? substr(bin2hex(random_bytes(8)), 0, 12));
    if (!preg_match('/^[A-Za-z0-9_.-]{3,8}$/', $adminUser)) {
        throw new RuntimeException('El usuario administrador debe tener entre 3 y 8 caracteres válidos');
    }
    if (strlen($adminPassword) < 8 || strlen($adminPassword) > 12) {
        throw new RuntimeException('La contraseña administradora debe tener entre 8 y 12 caracteres');
    }
    $adminStatement = $pdo->prepare(
        'UPDATE usuario SET usuario = :usuario, contrasena = :password, tipo_usuario = 1, estado = 1 WHERE idusuario = 1'
    );
    $adminStatement->execute([':usuario' => $adminUser, ':password' => $adminPassword]);

    echo "Instalación completada. Migraciones aplicadas: $migrations\n";
    echo "Usuario administrador: $adminUser\n";
    echo "Contraseña temporal: $adminPassword\n";
    echo "Guarde la contraseña y cámbiela después del primer ingreso.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error de instalación: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
