<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/timezone.php';

class Conexion
{
    private string $driver = 'mysql';
    private string $host = 'localhost';
    private string $dbname = 'tpv20';
    private string $username = 'root';
    private string $passwd = 'root';

    public static function Conectar(): ?PDO
    {
        $config = new self();
        $config->loadEnvironment();

        $server = $config->driver . ':host=' . $config->host . ';dbname=' . $config->dbname . ';charset=utf8mb4';

        try {
            $conexion = new PDO($server, $config->username, $config->passwd);
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $conexion->exec('SET time_zone = ' . $conexion->quote(appDatabaseTimezoneOffset()));
        } catch (PDOException $e) {
            error_log('ERROR AL CONECTARSE A LA BASE DE DATOS: ' . $e->getMessage());
            $conexion = null;
            echo '<span class="label label-danger label-block">ERROR AL CONECTARSE A LA BASE DE DATOS, PRESIONE F5</span>';
            exit();
        }

        return $conexion;
    }

    private function loadEnvironment(): void
    {
        $env = __DIR__ . '/../config/.env';

        if (file_exists($env)) {
            $lines = file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                [$key, $value] = array_map('trim', explode('=', $line, 2));
                putenv("$key=$value");
            }
        }

        $this->driver = getenv('DB_DRIVER') ?: $this->driver;
        $this->host = getenv('DB_HOST') ?: $this->host;
        $this->dbname = getenv('DB_NAME') ?: $this->dbname;
        $this->username = getenv('DB_USER') ?: $this->username;
        $this->passwd = getenv('DB_PASS') ?: $this->passwd;
    }
}
