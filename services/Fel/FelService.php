<?php

declare(strict_types=1);

namespace Tpv20\Fel;

use PDO;
use RuntimeException;
use Throwable;

final class FelService
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function certifySale(int $saleId): array
    {
        $document = $this->findDocument($saleId);
        if (!$document) return ['status' => 'error', 'message' => 'No existe documento FEL para la venta'];
        if ($document['estado'] === 'CERTIFICADO') {
            return ['status' => 'certified', 'message' => 'La venta ya esta certificada', 'uuid' => $document['uuid']];
        }
        if ($document['estado'] !== 'PENDIENTE') {
            return ['status' => strtolower($document['estado']), 'message' => 'El documento FEL no esta disponible para envio automatico'];
        }

        $configuration = (new FelConfigurationRepository($this->connection))->findActive();
        if (!$configuration || (int) $configuration['idfelconfiguracion'] !== (int) $document['idfelconfiguracion']) {
            return $this->markWithoutAttempt($document, 'FALLIDO', 'CONFIG_ERROR', 'La configuracion FEL no esta activa');
        }
        require_once __DIR__ . '/../../config/encrypter.php';
        $configuration['clave'] = decrypt((string) $configuration['clave_cifrada']);
        unset($configuration['clave_cifrada']);

        $attempt = $this->beginAttempt($document);
        try {
            $sale = $this->loadSale($saleId, (string) $document['numero_transaccion']);
            $xml = (new EcofacturaXmlBuilder())->build($sale);
            $this->saveXml((int) $document['idfeldocumento'], $xml);
            $result = (new EcofacturaGateway($configuration))->certify($xml, (string) $document['request_id']);
            $this->finishAttempt($document, $attempt, $result);
            return $result['success']
                ? ['status' => 'certified', 'message' => 'Factura FEL certificada', 'uuid' => $result['uuid'], 'series' => $result['series'], 'number' => $result['number']]
                : ['status' => strtolower($result['status']), 'message' => $result['error_message'], 'error_code' => $result['error_code']];
        } catch (Throwable $e) {
            $result = ['success' => false, 'status' => 'FALLIDO', 'raw' => '', 'http_status' => 0,
                'error_code' => 'LOCAL_ERROR', 'error_message' => 'No fue posible preparar o procesar el documento FEL'];
            $this->finishAttempt($document, $attempt, $result);
            error_log('ERROR PROCESANDO FEL VENTA ' . $saleId . ': ' . $e->getMessage());
            return ['status' => 'failed', 'message' => $result['error_message'], 'error_code' => 'LOCAL_ERROR'];
        }
    }

    private function findDocument(int $saleId): ?array
    {
        $stmt = $this->connection->prepare("SELECT * FROM fel_documento WHERE idventa=:id AND tipo_documento='FACT' LIMIT 1");
        $stmt->execute([':id' => $saleId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function loadSale(int $saleId, string $transactionNumber): array
    {
        $stmt = $this->connection->prepare(
            "SELECT v.*, c.nombre_cliente AS cliente_nombre, c.numero_nit AS cliente_nit,
                    c.direccion_cliente AS cliente_direccion, c.email AS cliente_email,
                    p.codigo_establecimiento, cur.CurrencyISO AS moneda_iso
               FROM venta v LEFT JOIN cliente c ON c.idcliente=v.idcliente
               CROSS JOIN parametro p LEFT JOIN currency cur ON cur.idcurrency=p.idcurrency
              WHERE v.idventa=:id LIMIT 1"
        );
        $stmt->execute([':id' => $saleId]);
        $sale = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sale) throw new RuntimeException('La venta FEL no existe');
        $itemsStmt = $this->connection->prepare(
            "SELECT d.*, pr.nombre_producto,
                    COALESCE(NULLIF(pr.codigo_interno,''), NULLIF(pr.codigo_barra,''), CONCAT('ITEM',pr.idproducto)) AS codigo,
                    pre.siglas AS unidad_medida, pr.inventariable, pr.exento AS producto_exento
               FROM detalleventa d JOIN producto pr ON pr.idproducto=d.idproducto
               JOIN presentacion pre ON pre.idpresentacion=pr.idpresentacion
              WHERE d.idventa=:id ORDER BY pr.idproducto"
        );
        $itemsStmt->execute([':id' => $saleId]);
        $sale['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        $sale['numero_transaccion'] = $transactionNumber;
        return $sale;
    }

    private function beginAttempt(array $document): int
    {
        $this->connection->beginTransaction();
        try {
            $claim = $this->connection->prepare("UPDATE fel_documento SET estado='ENVIANDO', fecha_actualizacion=NOW() WHERE idfeldocumento=:id AND estado='PENDIENTE'");
            $claim->execute([':id' => $document['idfeldocumento']]);
            if ($claim->rowCount() !== 1) throw new RuntimeException('El documento FEL ya esta siendo procesado');
            $numberStmt = $this->connection->prepare('SELECT COALESCE(MAX(numero_intento),0)+1 FROM fel_intento WHERE idfeldocumento=:id');
            $numberStmt->execute([':id' => $document['idfeldocumento']]);
            $number = (int) $numberStmt->fetchColumn();
            $insert = $this->connection->prepare("INSERT INTO fel_intento (idfeldocumento,numero_intento,estado,inicio_at) VALUES (:id,:numero,'ENVIANDO',NOW())");
            $insert->execute([':id' => $document['idfeldocumento'], ':numero' => $number]);
            $attemptId = (int) $this->connection->lastInsertId();
            $this->connection->commit();
            return $attemptId;
        } catch (Throwable $e) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            throw $e;
        }
    }

    private function saveXml(int $documentId, string $xml): void
    {
        $stmt = $this->connection->prepare("UPDATE fel_documento SET xml_solicitud=:xml, fecha_actualizacion=NOW() WHERE idfeldocumento=:id AND estado='ENVIANDO'");
        $stmt->execute([':xml' => $xml, ':id' => $documentId]);
    }

    private function finishAttempt(array $document, int $attemptId, array $result): void
    {
        $this->connection->beginTransaction();
        try {
            $status = $result['success'] ? 'CERTIFICADO' : $result['status'];
            $update = $this->connection->prepare(
                'UPDATE fel_documento SET estado=:estado, respuesta_raw=:raw, uuid=:uuid,
                 serie=:serie, numero=:numero, codigo_error=:codigo, mensaje_error=:mensaje,
                 fecha_certificacion=:certificado, fecha_actualizacion=NOW()
                 WHERE idfeldocumento=:id'
            );
            $update->execute([':estado'=>$status, ':raw'=>$result['raw'], ':uuid'=>$result['uuid']??null,
                ':serie'=>$result['series']??null, ':numero'=>$result['number']??null,
                ':codigo'=>$result['error_code']??null, ':mensaje'=>$result['error_message']??null,
                ':certificado'=>$result['certified_at']??null, ':id'=>$document['idfeldocumento']]);
            $attempt = $this->connection->prepare('UPDATE fel_intento SET estado=:estado,http_status=:http,codigo_respuesta=:codigo,mensaje=:mensaje,respuesta_raw=:raw,fin_at=NOW() WHERE idfelintento=:id');
            $attempt->execute([':estado'=>$status, ':http'=>$result['http_status']??null,
                ':codigo'=>$result['error_code']??null, ':mensaje'=>$result['error_message']??null,
                ':raw'=>$result['raw'], ':id'=>$attemptId]);
            $sale = $this->connection->prepare('UPDATE venta SET fel_estado=:estado, fel_enviado_at=:fecha WHERE idventa=:id');
            $sale->execute([':estado'=>$status, ':fecha'=>$result['success']?($result['certified_at']??date('Y-m-d H:i:s')):null, ':id'=>$document['idventa']]);
            $this->connection->commit();
        } catch (Throwable $e) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            throw $e;
        }
    }

    private function markWithoutAttempt(array $document, string $status, string $code, string $message): array
    {
        $stmt = $this->connection->prepare('UPDATE fel_documento SET estado=:estado,codigo_error=:codigo,mensaje_error=:mensaje,fecha_actualizacion=NOW() WHERE idfeldocumento=:id');
        $stmt->execute([':estado'=>$status, ':codigo'=>$code, ':mensaje'=>$message, ':id'=>$document['idfeldocumento']]);
        $sale = $this->connection->prepare('UPDATE venta SET fel_estado=:estado WHERE idventa=:id');
        $sale->execute([':estado'=>$status, ':id'=>$document['idventa']]);
        return ['status'=>'failed','message'=>$message,'error_code'=>$code];
    }
}
