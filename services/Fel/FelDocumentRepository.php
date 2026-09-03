<?php

declare(strict_types=1);

namespace Tpv20\Fel;

use PDO;
use RuntimeException;

final class FelDocumentRepository
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function findInvoiceBySale(int $saleId): ?array
    {
        $statement = $this->connection->prepare(
            "SELECT * FROM fel_documento
              WHERE idventa = :idventa AND tipo_documento = 'FACT'
              LIMIT 1"
        );
        $statement->execute([':idventa' => $saleId]);
        $document = $statement->fetch(PDO::FETCH_ASSOC);

        return $document ?: null;
    }

    public function createPending(int $saleId, int $configurationId, string $transactionNumber): array
    {
        $existing = $this->findInvoiceBySale($saleId);
        if ($existing) {
            return $existing;
        }

        $requestId = self::uuidV4();
        $statement = $this->connection->prepare(
            "INSERT INTO fel_documento
             (idventa, idfelconfiguracion, proveedor, tipo_documento,
              request_id, numero_transaccion, estado, fecha_creacion)
             VALUES (:idventa, :config, 'ECOFACTURA', 'FACT',
                     :request_id, :transaccion, 'PENDIENTE', NOW())"
        );
        $statement->execute([
            ':idventa' => $saleId,
            ':config' => $configurationId,
            ':request_id' => $requestId,
            ':transaccion' => $transactionNumber,
        ]);

        $document = $this->findInvoiceBySale($saleId);
        if (!$document) {
            throw new RuntimeException('No fue posible crear el documento FEL pendiente');
        }

        return $document;
    }

    public function saveRequestXml(int $documentId, string $xml): void
    {
        $statement = $this->connection->prepare(
            "UPDATE fel_documento
                SET xml_solicitud = :xml, fecha_actualizacion = NOW()
              WHERE idfeldocumento = :id AND estado = 'PENDIENTE'"
        );
        $statement->execute([':xml' => $xml, ':id' => $documentId]);
    }

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8) . '-'
            . substr($hex, 8, 4) . '-'
            . substr($hex, 12, 4) . '-'
            . substr($hex, 16, 4) . '-'
            . substr($hex, 20);
    }
}

