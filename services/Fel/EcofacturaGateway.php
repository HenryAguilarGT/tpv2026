<?php

declare(strict_types=1);

namespace Tpv20\Fel;

/**
 * Frontera de integracion con Ecofactura.
 *
 * El transporte queda deliberadamente bloqueado hasta cargar y comprobar el
 * contrato oficial del sandbox. Esto evita tratar como real el endpoint
 * tentativo encontrado en el prototipo Laravel.
 */
final class EcofacturaGateway implements FelGatewayInterface
{
    public function __construct(private readonly array $config = [])
    {
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['activo'])
            && !empty($this->config['base_url'])
            && !empty($this->config['cliente'])
            && !empty($this->config['usuario'])
            && !empty($this->config['clave']);
    }

    public function validateNit(string $nit): array
    {
        throw new FelNotConfiguredException(
            'La validacion NIT se habilitara al configurar el contrato del sandbox de Ecofactura'
        );
    }

    public function certify(string $xml, string $requestId): array
    {
        throw new FelNotConfiguredException(
            'La certificacion se habilitara al configurar el contrato del sandbox de Ecofactura'
        );
    }
}

