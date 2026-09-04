<?php

declare(strict_types=1);

namespace Tpv20\Fel;

use DOMDocument;
use InvalidArgumentException;

final class EcofacturaXmlBuilder
{
    public function build(array $sale): string
    {
        if (empty($sale['items'])) {
            throw new InvalidArgumentException('La venta FEL no contiene productos');
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = false;
        $root = $dom->createElementNS('FEL', 'stdTWS');
        $dom->appendChild($root);

        $this->add($dom, $root, 'TrnEstNum', (string) ($sale['codigo_establecimiento'] ?: '1'));
        $this->add($dom, $root, 'TipTrnCod', 'FACT');
        $this->add($dom, $root, 'TrnNum', (string) $sale['numero_transaccion']);
        $this->add($dom, $root, 'TrnFec', substr((string) $sale['fecha_venta'], 0, 10));
        $currency = strtoupper((string) ($sale['moneda_iso'] ?: 'GTQ'));
        $this->add($dom, $root, 'MonCod', $currency === 'QTG' ? 'GTQ' : $currency);
        $this->add($dom, $root, 'TrnBenConNIT', $this->normalizeNit((string) ($sale['cliente_nit'] ?? '')));
        $this->add($dom, $root, 'TrnExp', '0');
        $this->add($dom, $root, 'TrnExento', (float) $sale['exento'] > 0 ? '1' : '0');
        $this->add($dom, $root, 'TrnFraseTipo', '0');
        $this->add($dom, $root, 'TrnEscCod', '0');
        $this->add($dom, $root, 'TrnEFACECliCod', (string) ($sale['idcliente'] ?? ''));
        $this->add($dom, $root, 'TrnEFACECliNom', (string) ($sale['cliente_nombre'] ?: 'CONSUMIDOR FINAL'));
        $this->add($dom, $root, 'TrnEFACECliDir', (string) ($sale['cliente_direccion'] ?: 'CIUDAD DE GUATEMALA'));
        $this->add($dom, $root, 'TrnObs', '0');
        $this->add($dom, $root, 'TrnEmail', (string) ($sale['cliente_email'] ?? ''));

        $details = $dom->createElementNS('FEL', 'stdTWSD');
        $root->appendChild($details);
        foreach ($sale['items'] as $index => $item) {
            $line = $dom->createElementNS('FEL', 'stdTWS.stdTWSCIt.stdTWSDIt');
            $details->appendChild($line);
            $this->add($dom, $line, 'TrnLiNum', (string) ($index + 1));
            $this->add($dom, $line, 'TrnArtCod', $this->normalizeCode((string) ($item['codigo'] ?: 'ITEM')));
            $this->add($dom, $line, 'TrnArtNom', (string) $item['nombre_producto']);
            $this->add($dom, $line, 'TrnCan', $this->decimal($item['cantidad']));
            // TPV20 almacena el precio final con IVA incluido. No se multiplica por 1.12.
            $this->add($dom, $line, 'TrnVUn', $this->decimal($item['precio_unitario']));
            $this->add($dom, $line, 'TrnUniMed', (string) ($item['unidad_medida'] ?: 'UNI'));
            $this->add($dom, $line, 'TrnVDes', $this->decimal($item['descuento']));
            $this->add($dom, $line, 'TrnArtBienSer', (int) $item['inventariable'] === 1 ? 'B' : 'S');
            $this->add($dom, $line, 'TrnArtImpAdiCod', '0');
            $this->add($dom, $line, 'TrnArtImpAdiUniGrav', '0');
        }

        $xml = $dom->saveXML();
        if ($xml === false) {
            throw new InvalidArgumentException('No fue posible generar el XML FEL');
        }
        return $xml;
    }

    private function add(DOMDocument $dom, \DOMElement $parent, string $name, string $value): void
    {
        $element = $dom->createElementNS('FEL', $name);
        $element->appendChild($dom->createTextNode($value));
        $parent->appendChild($element);
    }

    private function normalizeNit(string $nit): string
    {
        $nit = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $nit));
        return $nit === '' || $nit === 'CF' ? 'CF' : $nit;
    }

    private function normalizeCode(string $code): string
    {
        $code = (string) preg_replace('/[^A-Za-z0-9]/', '', $code);
        return substr($code !== '' ? $code : 'ITEM', 0, 50);
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 6, '.', '');
    }
}
