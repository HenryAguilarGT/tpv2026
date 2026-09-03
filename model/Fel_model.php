<?php

declare(strict_types=1);

require_once __DIR__ . '/Conexion.php';
require_once __DIR__ . '/../config/encrypter.php';

class FelModel extends Conexion
{
    public static function Obtener_Configuracion(): array
    {
        $db = Conexion::Conectar();
        $stmt = $db->query(
            "SELECT p.idparametro, p.nombre_empresa, p.nombre_comercial,
                    p.numero_nit AS cui_emisor, p.numero_nrc AS nit_emisor,
                    p.direccion_empresa, p.codigo_establecimiento,
                    p.porcentaje_iva, p.fel_habilitado,
                    fc.idfelconfiguracion, fc.proveedor, fc.cliente, fc.usuario,
                    fc.base_url, fc.wsdl_nit, fc.ambiente,
                    fc.timeout_conexion, fc.timeout_respuesta,
                    fc.verificar_tls, fc.activo,
                    IF(fc.clave_cifrada IS NULL OR fc.clave_cifrada = '', 0, 1) AS tiene_clave
               FROM parametro p
               LEFT JOIN fel_configuracion fc
                 ON fc.idparametro = p.idparametro AND fc.proveedor = 'ECOFACTURA'
              ORDER BY p.idparametro ASC LIMIT 1"
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public static function Esta_Habilitado(): bool
    {
        $config = self::Obtener_Configuracion();
        return !empty($config['fel_habilitado']) && !empty($config['activo']);
    }

    public static function Guardar_Configuracion(array $datos): array
    {
        $db = Conexion::Conectar();
        try {
            $db->beginTransaction();
            $stmtParametro = $db->prepare(
                'UPDATE parametro
                    SET nombre_comercial = :nombre_comercial,
                        codigo_establecimiento = :establecimiento,
                        fel_habilitado = :fel_habilitado
                  WHERE idparametro = :idparametro'
            );
            $stmtParametro->execute([
                ':nombre_comercial' => $datos['nombre_comercial'],
                ':establecimiento' => $datos['codigo_establecimiento'],
                ':fel_habilitado' => $datos['fel_habilitado'],
                ':idparametro' => $datos['idparametro'],
            ]);

            $stmtExiste = $db->prepare(
                "SELECT idfelconfiguracion, clave_cifrada FROM fel_configuracion
                  WHERE idparametro = :idparametro AND proveedor = 'ECOFACTURA'
                  FOR UPDATE"
            );
            $stmtExiste->execute([':idparametro' => $datos['idparametro']]);
            $existente = $stmtExiste->fetch(PDO::FETCH_ASSOC);
            $claveCifrada = $datos['clave'] !== ''
                ? encrypt($datos['clave'])
                : ($existente['clave_cifrada'] ?? '');

            if ($claveCifrada === '') {
                throw new RuntimeException('Ingrese la clave de Ecofactura');
            }

            $campos = [
                ':cliente' => $datos['cliente'], ':usuario' => $datos['usuario'],
                ':clave' => $claveCifrada, ':base_url' => $datos['base_url'],
                ':wsdl_nit' => $datos['wsdl_nit'] ?: null, ':ambiente' => $datos['ambiente'],
                ':timeout_conexion' => $datos['timeout_conexion'],
                ':timeout_respuesta' => $datos['timeout_respuesta'],
                ':verificar_tls' => $datos['verificar_tls'], ':activo' => $datos['activo'],
            ];
            if ($existente) {
                $campos[':id'] = $existente['idfelconfiguracion'];
                $stmt = $db->prepare(
                    'UPDATE fel_configuracion SET cliente=:cliente, usuario=:usuario,
                     clave_cifrada=:clave, base_url=:base_url, wsdl_nit=:wsdl_nit,
                     ambiente=:ambiente, timeout_conexion=:timeout_conexion,
                     timeout_respuesta=:timeout_respuesta, verificar_tls=:verificar_tls,
                     activo=:activo, fecha_actualizacion=NOW()
                     WHERE idfelconfiguracion=:id'
                );
            } else {
                $campos[':idparametro'] = $datos['idparametro'];
                $stmt = $db->prepare(
                    "INSERT INTO fel_configuracion
                     (idparametro, proveedor, cliente, usuario, clave_cifrada,
                      base_url, wsdl_nit, ambiente, timeout_conexion,
                      timeout_respuesta, verificar_tls, activo, fecha_creacion)
                     VALUES (:idparametro, 'ECOFACTURA', :cliente, :usuario, :clave,
                      :base_url, :wsdl_nit, :ambiente, :timeout_conexion,
                      :timeout_respuesta, :verificar_tls, :activo, NOW())"
                );
            }
            $stmt->execute($campos);
            $db->commit();
            return ['status' => 'success', 'message' => 'Configuracion FEL guardada'];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('ERROR GUARDANDO CONFIGURACION FEL: ' . $e->getMessage());
            return ['status' => 'error', 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'No fue posible guardar la configuracion'];
        }
    }
}
