<?php

declare(strict_types=1);

/**
 * Utilidades de cifrado usando OpenSSL.
 * Reemplaza la implementación basada en mcrypt (eliminada en PHP 7.2).
 */

function encrypt(string $text): string
{
    $key = 'LORDVADER';
    $method = 'AES-256-CBC';
    $iv = substr(hash('sha256', $key), 0, 16);
    $encrypted = openssl_encrypt($text, $method, $key, 0, $iv);
    return base64_encode($encrypted);
}

function decrypt(string $text): string
{
    $key = 'LORDVADER';
    $method = 'AES-256-CBC';
    $iv = substr(hash('sha256', $key), 0, 16);
    $decrypted = openssl_decrypt(base64_decode($text), $method, $key, 0, $iv);
    return trim((string) $decrypted);
}