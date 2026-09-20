#!/usr/bin/env php
<?php

declare(strict_types=1);

use Tpv20\Setup\Bootstrap;
use Tpv20\Setup\Installer;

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
    $envPath = isset($options['env-file']) ? (string) $options['env-file'] : TPV_ROOT . '/config/database.local.php';
    $adminUser = (string) ($options['admin-user'] ?? 'admin');
    $adminPassword = (string) ($options['admin-password'] ?? substr(bin2hex(random_bytes(8)), 0, 12));
    $result = (new Installer(TPV_ROOT))->install(
        $config, $adminUser, $adminPassword, $envPath, isset($options['force']),
        static function (string $stage, string $message): void { echo $message, "...\n"; }
    );
    if (!isset($options['env-file'])) {
        file_put_contents(
            TPV_ROOT . '/config/installed.lock.php',
            "<?php\n\nreturn ['installed_at' => " . var_export(date(DATE_ATOM), true) . "];\n",
            LOCK_EX
        );
    }

    echo "Instalación completada. Migraciones aplicadas: {$result['migrations']}\n";
    echo "Usuario administrador: $adminUser\n";
    echo "Contraseña temporal: $adminPassword\n";
    echo "Guarde la contraseña y cámbiela después del primer ingreso.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error de instalación: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
