<?php
$objFel = new Fel();
$fel = $objFel->Obtener_Configuracion();
if ((int) $tipo_usuario === 1 && $fel) {
?>
<div class="content-wrapper">
  <div class="content">
    <div class="panel panel-flat">
      <div class="panel-heading">
        <h4 class="panel-title"><i class="icon-certificate"></i> Configuración FEL — Ecofactura</h4>
      </div>
      <div class="panel-body">
        <div class="alert alert-warning alert-styled-left">
          Configurar estos datos no activa la certificación real hasta completar las pruebas del sandbox.
          La clave guardada nunca se vuelve a mostrar.
        </div>
        <form id="frmFel" autocomplete="off">
          <input type="hidden" name="idparametro" value="<?php echo (int) $fel['idparametro']; ?>">
          <div class="row">
            <div class="col-md-6"><div class="form-group"><label>Razón social</label><input class="form-control" value="<?php echo htmlspecialchars($fel['nombre_empresa'], ENT_QUOTES, 'UTF-8'); ?>" disabled></div></div>
            <div class="col-md-3"><div class="form-group"><label>NIT emisor</label><input class="form-control" value="<?php echo htmlspecialchars($fel['nit_emisor'], ENT_QUOTES, 'UTF-8'); ?>" disabled></div></div>
            <div class="col-md-3"><div class="form-group"><label>IVA configurado</label><input class="form-control" value="<?php echo htmlspecialchars($fel['porcentaje_iva'], ENT_QUOTES, 'UTF-8'); ?>%" disabled></div></div>
          </div>
          <div class="row">
            <div class="col-md-8"><div class="form-group"><label>Nombre comercial *</label><input name="nombre_comercial" class="form-control" maxlength="150" required value="<?php echo htmlspecialchars((string) $fel['nombre_comercial'], ENT_QUOTES, 'UTF-8'); ?>"></div></div>
            <div class="col-md-4"><div class="form-group"><label>Código de establecimiento *</label><input name="codigo_establecimiento" class="form-control" maxlength="20" required value="<?php echo htmlspecialchars((string) $fel['codigo_establecimiento'], ENT_QUOTES, 'UTF-8'); ?>"></div></div>
          </div>
          <hr><h5>Credenciales y ambiente</h5>
          <div class="row">
            <div class="col-md-4"><div class="form-group"><label>Cliente Ecofactura *</label><input name="cliente" class="form-control" maxlength="150" required value="<?php echo htmlspecialchars((string) $fel['cliente'], ENT_QUOTES, 'UTF-8'); ?>"></div></div>
            <div class="col-md-4"><div class="form-group"><label>Usuario *</label><input name="usuario" class="form-control" maxlength="150" required value="<?php echo htmlspecialchars((string) $fel['usuario'], ENT_QUOTES, 'UTF-8'); ?>"></div></div>
            <div class="col-md-4"><div class="form-group"><label>Clave <?php echo !empty($fel['tiene_clave']) ? '(dejar vacía para conservar)' : '*'; ?></label><input type="password" name="clave" class="form-control" maxlength="255" <?php echo empty($fel['tiene_clave']) ? 'required' : ''; ?>></div></div>
          </div>
          <div class="row">
            <div class="col-md-3"><div class="form-group"><label>Ambiente *</label><select name="ambiente" class="form-control"><option value="PRUEBAS" <?php echo ($fel['ambiente'] ?? 'PRUEBAS') === 'PRUEBAS' ? 'selected' : ''; ?>>Pruebas / Sandbox</option><option value="PRODUCCION" <?php echo ($fel['ambiente'] ?? '') === 'PRODUCCION' ? 'selected' : ''; ?>>Producción</option></select></div></div>
            <div class="col-md-9"><div class="form-group"><label>URL base *</label><input type="url" name="base_url" class="form-control" required placeholder="https://sandbox.ejemplo/" value="<?php echo htmlspecialchars((string) $fel['base_url'], ENT_QUOTES, 'UTF-8'); ?>"></div></div>
          </div>
          <div class="form-group"><label>WSDL para validación NIT</label><input type="url" name="wsdl_nit" class="form-control" placeholder="https://.../?wsdl" value="<?php echo htmlspecialchars((string) $fel['wsdl_nit'], ENT_QUOTES, 'UTF-8'); ?>"></div>
          <div class="row">
            <div class="col-md-3"><div class="form-group"><label>Timeout conexión</label><input type="number" name="timeout_conexion" min="1" max="60" class="form-control" value="<?php echo (int) ($fel['timeout_conexion'] ?: 10); ?>"></div></div>
            <div class="col-md-3"><div class="form-group"><label>Timeout respuesta</label><input type="number" name="timeout_respuesta" min="1" max="180" class="form-control" value="<?php echo (int) ($fel['timeout_respuesta'] ?: 60); ?>"></div></div>
            <div class="col-md-6">
              <label>Activación</label>
              <div class="checkbox"><label><input type="checkbox" name="verificar_tls" value="1" <?php echo !isset($fel['verificar_tls']) || $fel['verificar_tls'] ? 'checked' : ''; ?>> Verificar certificado TLS</label></div>
              <div class="checkbox"><label><input type="checkbox" name="activo" value="1" <?php echo !empty($fel['activo']) ? 'checked' : ''; ?>> Configuración técnica activa</label></div>
              <div class="checkbox"><label><input type="checkbox" name="fel_habilitado" value="1" <?php echo !empty($fel['fel_habilitado']) ? 'checked' : ''; ?>> Mostrar FEL en el punto de venta</label></div>
            </div>
          </div>
          <div class="text-right"><button type="submit" id="btnGuardarFel" class="btn btn-primary"><i class="icon-floppy-disk"></i> Guardar configuración</button></div>
        </form>
      </div>
    </div>
    <?php include('./includes/footer.inc.php'); ?>
  </div>
</div>
<script src="web/custom-js/fel-config.js"></script>
<?php } else { ?>
<div class="panel-body"><div class="alert alert-danger">No tiene permisos para configurar FEL.</div></div>
<?php } ?>
