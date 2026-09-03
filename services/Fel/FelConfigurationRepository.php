<?php

declare(strict_types=1);

namespace Tpv20\Fel;

use PDO;

final class FelConfigurationRepository
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function findActive(): ?array
    {
        $statement = $this->connection->query(
            "SELECT fc.*, p.nombre_empresa, p.nombre_comercial,
                    p.numero_nrc AS nit_emisor, p.numero_nit AS cui_emisor,
                    p.direccion_empresa, p.codigo_establecimiento,
                    p.porcentaje_iva, p.fel_habilitado
               FROM fel_configuracion fc
               JOIN parametro p ON p.idparametro = fc.idparametro
              WHERE fc.proveedor = 'ECOFACTURA'
                AND fc.activo = 1
                AND p.fel_habilitado = 1
              ORDER BY fc.idfelconfiguracion DESC
              LIMIT 1"
        );
        $configuration = $statement->fetch(PDO::FETCH_ASSOC);

        return $configuration ?: null;
    }
}
