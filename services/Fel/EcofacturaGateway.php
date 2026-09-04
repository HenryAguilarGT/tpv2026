<?php

declare(strict_types=1);

namespace Tpv20\Fel;

use DOMDocument;
use DOMXPath;

final class EcofacturaGateway implements FelGatewayInterface
{
    public function __construct(private readonly array $config)
    {
    }

    public function isConfigured(): bool
    {
        $productionAllowed = strtoupper((string) ($this->config['ambiente'] ?? 'PRUEBAS')) !== 'PRODUCCION'
            || getenv('FEL_ALLOW_PRODUCTION') === '1';
        return $productionAllowed && !empty($this->config['activo']) && !empty($this->config['base_url'])
            && !empty($this->config['cliente']) && !empty($this->config['usuario'])
            && !empty($this->config['clave']);
    }

    public function validateNit(string $nit): array
    {
        $this->assertConfigured();
        $nit = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $nit));
        if ($nit === '' || $nit === 'CF') {
            return ['valid' => $nit === 'CF', 'nit' => $nit, 'error_code' => 'INVALID_NIT', 'error_message' => 'NIT no valido para consulta'];
        }
        $nitEndpoint = !empty($this->config['wsdl_nit'])
            ? (string) $this->config['wsdl_nit']
            : $this->endpoint('areceptorinfo');
        $url = $nitEndpoint . (str_contains($nitEndpoint, '?') ? '&' : '?') . http_build_query([
            'Cliente' => $this->config['cliente'], 'Usuario' => $this->config['usuario'],
            'Clave' => $this->config['clave'], 'Receptorid' => $nit,
        ], '', '&', PHP_QUERY_RFC3986);
        $response = $this->request('GET', $url, [], null);
        $upper = strtoupper($response['body']);
        if (!$response['transport_ok']) {
            return ['valid' => false, 'nit' => $nit, 'error_code' => 'NETWORK_ERROR', 'error_message' => $response['error']];
        }
        if (str_contains($upper, '1050')) {
            return ['valid' => false, 'nit' => $nit, 'error_code' => '1050', 'error_message' => 'NIT invalido'];
        }
        if (str_contains($upper, '1051')) {
            return ['valid' => false, 'nit' => $nit, 'error_code' => '1051', 'error_message' => 'NIT no registrado'];
        }
        if ($response['http_status'] < 200 || $response['http_status'] >= 300 || str_contains($upper, 'ERROR')) {
            return ['valid' => false, 'nit' => $nit, 'error_code' => 'PROVIDER_ERROR', 'error_message' => $this->plainMessage($response['body'])];
        }
        $name = $this->receiverName($response['body']);
        if ($name === '') {
            return ['valid' => true, 'nit' => $nit, 'name' => '',
                'message' => 'NIT valido. Ingrese el nombre para facturar.'];
        }
        return ['valid' => true, 'nit' => $nit, 'name' => $name];
    }

    public function certify(string $xml, string $requestId): array
    {
        $this->assertConfigured();
        $soap = $this->buildSoapEnvelope($xml);
        $response = $this->request('POST', $this->endpoint('adocumento'), [
            'Content-Type: text/xml; charset=UTF-8',
            'SOAPAction: FELaction/ADOCUMENTO.Execute',
        ], $soap);
        if (!$response['transport_ok']) {
            return ['success' => false, 'status' => 'DESCONOCIDO', 'raw' => '',
                'http_status' => 0, 'error_code' => 'NETWORK_ERROR', 'error_message' => $response['error']];
        }
        return $this->parseCertificationResponse($response['body'], $response['http_status']);
    }

    public function parseCertificationResponse(string $body, int $httpStatus = 200): array
    {
        $result = ['success' => false, 'status' => 'FALLIDO', 'raw' => $body, 'http_status' => $httpStatus];
        if ($httpStatus === 404) {
            return $result + ['error_code' => 'ENDPOINT_NOT_FOUND', 'error_message' => 'Endpoint de certificacion no encontrado'];
        }
        if ($httpStatus < 200 || $httpStatus >= 300) {
            return $result + ['error_code' => 'HTTP_' . $httpStatus, 'error_message' => $this->plainMessage($body)];
        }
        $documents = [$body];
        $outer = $this->loadXml($body);
        if ($outer) {
            $xpath = new DOMXPath($outer);
            foreach ($xpath->query('//*[local-name()="Respuesta"]') ?: [] as $node) {
                $decoded = html_entity_decode(trim($node->textContent), ENT_QUOTES | ENT_XML1, 'UTF-8');
                if ($decoded !== '') {
                    $documents[] = $decoded;
                }
            }
        }
        foreach ($documents as $candidate) {
            $dom = $this->loadXml($candidate);
            if (!$dom) {
                continue;
            }
            $xpath = new DOMXPath($dom);
            $uuid = $this->firstText($xpath, ['uuid', 'UUID', 'NumeroAutorizacion']);
            $series = $this->firstText($xpath, ['serie', 'Serie']);
            $number = $this->firstText($xpath, ['numero', 'Numero']);
            foreach ($xpath->query('//*') ?: [] as $element) {
                if (!$uuid && $element->hasAttributes()) {
                    foreach ($element->attributes as $attribute) {
                        $name = strtolower($attribute->localName);
                        if ($name === 'numeroautorizacion' || $name === 'uuid') $uuid = trim($attribute->value);
                        elseif ($name === 'serie') $series = trim($attribute->value);
                        elseif ($name === 'numero') $number = trim($attribute->value);
                    }
                }
            }
            if ($uuid) {
                return ['success' => true, 'status' => 'CERTIFICADO', 'uuid' => $uuid,
                    'series' => $series ?: '', 'number' => $number ?: '',
                    'certified_at' => date('Y-m-d H:i:s'), 'raw' => $body, 'http_status' => $httpStatus];
            }
        }
        $code = $this->extractErrorCode($body);
        return $result + ['error_code' => $code, 'error_message' => $this->plainMessage($body)];
    }

    public function buildSoapEnvelope(string $xml): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $envelope = $dom->createElementNS('http://schemas.xmlsoap.org/soap/envelope/', 'soapenv:Envelope');
        $envelope->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:fel', 'FEL');
        $dom->appendChild($envelope);
        $envelope->appendChild($dom->createElementNS('http://schemas.xmlsoap.org/soap/envelope/', 'soapenv:Header'));
        $body = $dom->createElementNS('http://schemas.xmlsoap.org/soap/envelope/', 'soapenv:Body');
        $envelope->appendChild($body);
        $execute = $dom->createElementNS('FEL', 'fel:Documento.Execute');
        $body->appendChild($execute);
        foreach (['Cliente' => $this->config['cliente'], 'Usuario' => $this->config['usuario'],
                  'Clave' => $this->config['clave'], 'Nitemisor' => $this->config['cliente'], 'Xmldoc' => $xml] as $name => $value) {
            $node = $dom->createElementNS('FEL', 'fel:' . $name);
            $node->appendChild($dom->createTextNode((string) $value));
            $execute->appendChild($node);
        }
        return (string) $dom->saveXML();
    }

    private function request(string $method, string $url, array $headers, ?string $body): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => (int) ($this->config['timeout_conexion'] ?? 10),
            CURLOPT_TIMEOUT => (int) ($this->config['timeout_respuesta'] ?? 60),
            CURLOPT_SSL_VERIFYPEER => !empty($this->config['verificar_tls']),
            CURLOPT_SSL_VERIFYHOST => !empty($this->config['verificar_tls']) ? 2 : 0,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
        if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        $responseBody = curl_exec($curl);
        $error = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        return ['transport_ok' => $responseBody !== false, 'body' => $responseBody === false ? '' : (string) $responseBody,
            'http_status' => $status, 'error' => $error ?: 'No se recibio respuesta del proveedor'];
    }

    private function endpoint(string $operation): string
    {
        $base = rtrim((string) $this->config['base_url'], '/');
        return (str_ends_with(strtolower($base), '/fel') ? $base : $base . '/fel') . '/' . $operation;
    }

    private function assertConfigured(): void
    {
        if (!$this->isConfigured()) throw new FelNotConfiguredException('Ecofactura no tiene una configuracion activa completa');
    }

    private function loadXml(string $xml): ?DOMDocument
    {
        if (trim($xml) === '') return null;
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $loaded ? $dom : null;
    }

    private function firstText(DOMXPath $xpath, array $names): ?string
    {
        foreach ($names as $name) {
            $nodes = $xpath->query('//*[local-name()="' . $name . '"]');
            if ($nodes && $nodes->length && trim($nodes->item(0)->textContent) !== '') return trim($nodes->item(0)->textContent);
        }
        return null;
    }

    private function extractErrorCode(string $body): string
    {
        if (preg_match('/(?:Codigo|Error)\D{0,10}(\d+)/i', $body, $match)) return $match[1];
        return 'UNKNOWN';
    }

    private function plainMessage(string $body): string
    {
        $message = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($body, ENT_QUOTES | ENT_XML1, 'UTF-8'))));
        return substr($message !== '' ? $message : 'Respuesta no reconocida de Ecofactura', 0, 1000);
    }

    private function receiverName(string $body): string
    {
        $json = json_decode($body, true);
        if (is_array($json)) {
            $pending = [$json];
            while ($pending) {
                $current = array_pop($pending);
                foreach ($current as $key => $value) {
                    $normalizedKey = strtolower((string) preg_replace('/[^a-z]/i', '', (string) $key));
                    if (is_scalar($value) && in_array($normalizedKey, ['nombre', 'name', 'razonsocial', 'nombrereceptor'], true)) {
                        return trim((string) $value);
                    }
                    if (is_array($value)) $pending[] = $value;
                }
            }
        }

        $dom = $this->loadXml($body);
        if ($dom) {
            $xpath = new DOMXPath($dom);
            foreach (['NombreReceptor', 'RazonSocial', 'Nombre', 'name'] as $elementName) {
                $nodes = $xpath->query('//*[local-name()="' . $elementName . '"]');
                if ($nodes && $nodes->length && trim($nodes->item(0)->textContent) !== '') {
                    return trim($nodes->item(0)->textContent);
                }
            }
        }

        $plain = trim((string) preg_replace('/\s+/', ' ', strip_tags(
            html_entity_decode($body, ENT_QUOTES | ENT_XML1, 'UTF-8')
        )));
        return $plain === '' || $plain === 'Respuesta no reconocida de Ecofactura' ? '' : substr($plain, 0, 150);
    }
}
