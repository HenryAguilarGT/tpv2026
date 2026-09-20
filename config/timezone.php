<?php

declare(strict_types=1);

if (!defined('APP_TIMEZONE')) {
    $timezoneName = getenv('APP_TIMEZONE') ?: '';
    $phpConfigPath = __DIR__ . '/database.local.php';
    $envPath = __DIR__ . '/.env';

    if ($timezoneName === '' && is_file($phpConfigPath)) {
        $localConfig = require $phpConfigPath;
        $timezoneName = is_array($localConfig) ? (string) ($localConfig['APP_TIMEZONE'] ?? '') : '';
    }

    if ($timezoneName === '' && is_file($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if ($key === 'APP_TIMEZONE') {
                $timezoneName = trim($value, "\"'");
                break;
            }
        }
    }

    $timezoneName = $timezoneName !== '' ? $timezoneName : 'America/Guatemala';

    try {
        new DateTimeZone($timezoneName);
    } catch (Exception $exception) {
        error_log('Invalid APP_TIMEZONE; using America/Guatemala: ' . $exception->getMessage());
        $timezoneName = 'America/Guatemala';
    }

    define('APP_TIMEZONE', $timezoneName);
}

date_default_timezone_set(APP_TIMEZONE);

function appDatabaseTimezoneOffset(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))->format('P');
}
