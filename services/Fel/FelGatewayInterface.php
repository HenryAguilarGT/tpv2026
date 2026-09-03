<?php

declare(strict_types=1);

namespace Tpv20\Fel;

interface FelGatewayInterface
{
    public function isConfigured(): bool;

    /**
     * @return array{valid: bool, nit: string, name?: string, address?: string, error_code?: string, error_message?: string}
     */
    public function validateNit(string $nit): array;

    /**
     * @return array{success: bool, uuid?: string, series?: string, number?: string, certified_at?: string, raw: string, error_code?: string, error_message?: string}
     */
    public function certify(string $xml, string $requestId): array;
}

