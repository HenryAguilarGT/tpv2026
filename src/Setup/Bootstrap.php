<?php

declare(strict_types=1);

namespace Tpv20\Setup;

use PDO;
use RuntimeException;

final class Bootstrap
{
    public static function pdo(array $config, bool $withDatabase = true): PDO
    {
        $dsn = 'mysql:host=' . $config['host'] . ';charset=utf8mb4';
        if (!empty($config['port'])) {
            $dsn .= ';port=' . (int) $config['port'];
        }
        if ($withDatabase) {
            $dsn .= ';dbname=' . $config['name'];
        }

        return new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_general_ci',
        ]);
    }

    public static function validateDatabaseName(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new RuntimeException('El nombre de la base sólo puede contener letras, números y guion bajo');
        }
        return $name;
    }

    public static function writeEnv(string $path, array $config): void
    {
        if (str_ends_with($path, '.php')) {
            $values = [
                'DB_DRIVER' => 'mysql', 'DB_HOST' => $config['host'], 'DB_PORT' => (int) $config['port'],
                'DB_NAME' => $config['name'], 'DB_USER' => $config['user'], 'DB_PASS' => $config['pass'],
                'APP_TIMEZONE' => $config['timezone'],
            ];
            $contents = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($values, true) . ";\n";
            if (file_put_contents($path, $contents, LOCK_EX) === false) {
                throw new RuntimeException("No se pudo escribir $path");
            }
            @chmod($path, 0644);
            return;
        }

        $lines = [
            'DB_DRIVER=mysql',
            'DB_HOST=' . self::envValue($config['host']),
            'DB_PORT=' . (int) $config['port'],
            'DB_NAME=' . self::envValue($config['name']),
            'DB_USER=' . self::envValue($config['user']),
            'DB_PASS=' . self::envValue($config['pass']),
            'APP_TIMEZONE=' . self::envValue($config['timezone']),
        ];
        if (file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException("No se pudo escribir $path");
        }
        // Apache/PHP normally runs as a different user than the CLI installer.
        // The web server needs read access; the directory remains non-writable.
        @chmod($path, 0644);
    }

    private static function envValue(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_.:\/-]+$/', $value)) {
            return $value;
        }
        return '"' . addcslashes($value, "\\\"") . '"';
    }
}
