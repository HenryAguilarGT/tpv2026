<?php

declare(strict_types=1);

use Tpv20\Setup\Bootstrap;
use Tpv20\Setup\MigrationRunner;
use Tpv20\Setup\SqlImporter;

define('TPV_ROOT', dirname(__DIR__));

require_once TPV_ROOT . '/src/Setup/Bootstrap.php';
require_once TPV_ROOT . '/src/Setup/SqlImporter.php';
require_once TPV_ROOT . '/src/Setup/MigrationRunner.php';
require_once TPV_ROOT . '/src/Setup/Installer.php';

function setupLoadEnv(string $path): array
{
    $values = [];
    if (!is_file($path)) {
        return $values;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim(trim($value), "\"'");
    }
    return $values;
}

function setupConfig(array $overrides = []): array
{
    $phpConfigPath = TPV_ROOT . '/config/database.local.php';
    $phpConfig = is_file($phpConfigPath) ? require $phpConfigPath : [];
    $externalEnv = dirname(TPV_ROOT, 2) . '/.tpv2026.env';
    $configuredEnv = getenv('TPV_ENV_FILE') ?: $externalEnv;
    $env = setupLoadEnv(is_file($configuredEnv) ? $configuredEnv : TPV_ROOT . '/config/.env');
    return array_merge([
        'host' => getenv('DB_HOST') ?: ($phpConfig['DB_HOST'] ?? $env['DB_HOST'] ?? 'localhost'),
        'port' => getenv('DB_PORT') ?: ($phpConfig['DB_PORT'] ?? $env['DB_PORT'] ?? '3306'),
        'name' => getenv('DB_NAME') ?: ($phpConfig['DB_NAME'] ?? $env['DB_NAME'] ?? 'tpv20'),
        'user' => getenv('DB_USER') ?: ($phpConfig['DB_USER'] ?? $env['DB_USER'] ?? 'root'),
        'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($phpConfig['DB_PASS'] ?? $env['DB_PASS'] ?? ''),
        'timezone' => getenv('APP_TIMEZONE') ?: ($phpConfig['APP_TIMEZONE'] ?? $env['APP_TIMEZONE'] ?? 'America/Guatemala'),
    ], array_filter($overrides, static fn ($value) => $value !== false && $value !== null));
}

function setupMigrations(PDO $pdo): MigrationRunner
{
    return new MigrationRunner($pdo, TPV_ROOT . '/database/updates');
}
