<?php
$objFel = new Fel();
$fel = $objFel->Obtener_Configuracion();
if ((int) $tipo_usuario === 1 && $fel) {
    $escape = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>
<div class="content-wrapper">
  <div class="content">
    <div class="panel panel-flat">
      <div class="panel-heading">
        <h4 class="panel-title"><i class="icon-certificate"></i> Configuración FEL — Ecofactura</h4>
      </div>
      <div class="panel-body">
        <div class="alert alert-info alert-styled-left">
          Ingrese las credenciales entregadas por Ecofactura. La clave guardada nunca se vuelve a mostrar.
        </div>
        <form id="frmFel" autocomplete="off">
          <input type="hidden" name="idparametro" value="<?php echo (int) $fel['idparametro']; ?>">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Cliente *</label>
                <input name="cliente" class="form-control" maxlength="150" autocomplete="off" required value="<?php echo $escape($fel['cliente']); ?>">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Usuario *</label>
                <input name="usuario" class="form-control" maxlength="150" autocomplete="off" required value="<?php echo $escape($fel['usuario']); ?>">
              </div>
            </div>
          </div>
          <div class="form-group">
            <label>Clave <?php echo !empty($fel['tiene_clave']) ? '(dejar vacía para conservar la actual)' : '*'; ?></label>
            <input type="password" name="clave" class="form-control" maxlength="255" autocomplete="new-password" <?php echo empty($fel['tiene_clave']) ? 'required' : ''; ?>>
          </div>
          <div class="form-group">
            <label>Base URL *</label>
            <input type="url" name="base_url" class="form-control" required placeholder="http://pruebas.ecofactura.com.gt:8080" value="<?php echo $escape($fel['base_url']); ?>">
            <span class="help-block">Ingrese la URL base sin añadir <code>/fel</code>.</span>
          </div>
          <div class="form-group">
            <label>Ambiente *</label>
            <select name="ambiente" class="form-control">
              <option value="PRUEBAS" <?php echo ($fel['ambiente'] ?? 'PRUEBAS') === 'PRUEBAS' ? 'selected' : ''; ?>>Pruebas</option>
              <option value="PRODUCCION" <?php echo ($fel['ambiente'] ?? '') === 'PRODUCCION' ? 'selected' : ''; ?>>Producción</option>
            </select>
          </div>
          <div class="checkbox">
            <label>
              <input type="checkbox" name="activo" value="1" <?php echo !empty($fel['activo']) && !empty($fel['fel_habilitado']) ? 'checked' : ''; ?>>
              Activa y disponible en el punto de venta
            </label>
          </div>
          <div class="text-right">
            <button type="submit" id="btnGuardarFel" class="btn btn-primary">
              <i class="icon-floppy-disk"></i> Guardar configuración
            </button>
          </div>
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
