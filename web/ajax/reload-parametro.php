<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../../config/autoload.php');


	$objParametro =  new Parametro();

 ?>
		<table class="table datatable-basic table-xxs table-hover">
						<thead>
							<tr>
								<th>No</th>
								<th>Empresa</th>
								<th>Propietario</th>
								<th>RUC</th>
								<th>% IGV</th>
								<th class="text-center">Opciones</th>
							</tr>
						</thead>

						<tbody>

						  <?php
								$filas = $objParametro->Listar_Parametros();
								if (is_array($filas) || is_object($filas))
								{
								foreach ($filas as $row => $column)
								{

									$nit = $column['numero_nit'];
									
								?>
									<tr>
					                	<td><?php print($column['idparametro']); ?></td>
					                	<td><?php print($column['nombre_empresa']); ?></td>
					                	<td><?php print($column['propietario']); ?></td>
					                	<td><?php print($column['numero_nrc']); ?></td>
					                	<td><?php print($column['porcentaje_iva']); ?></td>
					                	<td class="text-center">
										<ul class="icons-list">
											<li class="dropdown">
												<a href="#" class="dropdown-toggle" data-toggle="dropdown">
													<i class="icon-menu9"></i>
												</a>

												<ul class="dropdown-menu dropdown-menu-right">
													<li><a
													href="javascript:;" data-toggle="modal" data-target="#modal_iconified"
													onclick="openParametro('editar',
																'<?php print($column["idparametro"]); ?>',
																'<?php print($column["nombre_empresa"]); ?>',
																'<?php print($column["propietario"]); ?>',
																'<?php print($nit); ?>',
																'<?php print($column["numero_nrc"]); ?>',
																'<?php print($column["porcentaje_iva"]); ?>',
																'<?php print($column["porcentaje_retencion"]); ?>',
																'<?php print($column["monto_retencion"]); ?>',
																'<?php print($column["idcurrency"]); ?>',
																'<?php print($column["direccion_empresa"]); ?>')">
												   <i class="icon-pencil6">
											       </i> Editar</a></li>
													<li><a
													href="javascript:;" data-toggle="modal" data-target="#modal_iconified"
													onclick="openParametro('ver',
																'<?php print($column["idparametro"]); ?>',
																'<?php print($column["nombre_empresa"]); ?>',
																'<?php print($column["propietario"]); ?>',
																'<?php print($nit); ?>',
																'<?php print($column["numero_nrc"]); ?>',
																'<?php print($column["porcentaje_iva"]); ?>',
																'<?php print($column["porcentaje_retencion"]); ?>',
																'<?php print($column["monto_retencion"]); ?>',
																'<?php print($column["idcurrency"]); ?>',
																'<?php print($column["direccion_empresa"]); ?>')">
													<i class=" icon-eye8">
													</i> Ver</a></li>
												</ul>
											</li>
										</ul>
									</td>
					                </tr>
								<?php
								}
							}
							?>

						</tbody>
					</table>

<script type="text/javascript" src="web/custom-js/parametro.js"></script>
