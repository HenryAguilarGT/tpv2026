<?php

declare(strict_types=1);

// app.conf.php es el archivo que maneja toda la aplicacion.
define('DEFAULT_VIEW', 'Login');  // layout vista si no ha iniciado sesion
define('DEFAULT_LAYOUT', 'general.lyt.php'); // default para el resto del contenido
define('PATH_VIEW', realpath(__DIR__ . '/../view/')); // carpeta de vista
define('PATH_LAYOUT', realpath(__DIR__ . '/../layout')); // carpeta de layout

// esto lo necesito en el index
$conf['Login'] = [
    'file' => 'login.vw.php',
    'layout' => 'login.lyt.php',
];

$conf['error_404'] = [
    'file' => '404.vw.php',
    'layout' => 'error.lyt.php',
];

$conf['Inicio'] = [
    'file' => 'home.vw.php',
    'layout' => 'home.lyt.php',
];

$conf['Acerca-de'] = [
    'file' => 'info.vw.php',
    'layout' => 'home.lyt.php',
];

// Almacen
$conf['Categoria'] = ['file' => 'categoria.vw.php'];
$conf['Presentacion'] = ['file' => 'presentacion.vw.php'];
$conf['Marca'] = ['file' => 'marca.vw.php'];
$conf['Producto'] = ['file' => 'producto.vw.php'];
$conf['Perecederos'] = ['file' => 'perecedero.vw.php'];
// Almacen

// Cotizaciones
$conf['Cotizacion'] = [
    'file' => 'cotizacion.vw.php',
    'layout' => 'pos.lyt.php',
];

$conf['Cotizaciones'] = ['file' => 'cotizaciones.vw.php'];
// Cotizaciones

// Compras
$conf['Proveedor'] = ['file' => 'proveedor.vw.php'];

$conf['Compras'] = [
    'file' => 'compra.vw.php',
    'layout' => 'pos.lyt.php',
];

$conf['Compras-Fecha'] = ['file' => 'comprasfecha.vw.php'];
$conf['Compras-Mes'] = ['file' => 'comprasmes.vw.php'];
$conf['Historico-Precios'] = ['file' => 'historico.vw.php'];
// Compras

// Caja
$conf['Caja'] = ['file' => 'caja.vw.php'];
$conf['Historico-Caja'] = ['file' => 'historicocaja.vw.php'];
// Caja

// Ventas
$conf['Clientes'] = ['file' => 'cliente.vw.php'];

$conf['POS'] = [
    'file' => 'pos.vw.php',
    'layout' => 'pos.lyt.php',
];

$conf['Venta-Diaria'] = ['file' => 'ventadiaria.vw.php'];
$conf['Ventas-Fecha'] = ['file' => 'ventasfecha.vw.php'];
$conf['Ventas-Mes'] = ['file' => 'ventasmes.vw.php'];
// Ventas

// Inventario
$conf['Abrir-Inventario'] = ['file' => 'abririnventario.vw.php'];
$conf['Kardex'] = ['file' => 'kardex.vw.php'];
// Inventario

// Documentos
$conf['Tipo-Comprobante'] = ['file' => 'tipocomprobante.vw.php'];
$conf['Tirajes'] = ['file' => 'tirajes.vw.php'];
// Documentos

// Usuarios
$conf['Empleados'] = ['file' => 'empleados.vw.php'];
$conf['Usuario'] = ['file' => 'usuario.vw.php'];
// Usuarios

// Ajustes
$conf['Parametros'] = ['file' => 'parametros.vw.php'];
$conf['FEL-Configuracion'] = ['file' => 'felconfig.vw.php'];
$conf['Monedas'] = ['file' => 'monedas.vw.php'];
$conf['Backup'] = ['file' => 'respaldos.vw.php'];
$conf['Do-Backup'] = ['file' => 'makebu.vw.php'];
// Ajustes

// Creditos
$conf['Creditos'] = ['file' => 'credito.vw.php'];
$conf['CreditosProveedor'] = ['file' => 'creditoproveedor.vw.php'];
// Creditos

// Taller
$conf['Taller'] = ['file' => 'taller.vw.php'];
$conf['Tecnicos'] = ['file' => 'tecnicos.vw.php'];
// Taller

// Apartados
$conf['POS-A'] = [
    'file' => 'pos-a.vw.php',
    'layout' => 'pos.lyt.php',
];

$conf['Apartados-Diarios'] = ['file' => 'apartadodiario.vw.php'];
$conf['Apartados-Fecha'] = ['file' => 'apartadosfecha.vw.php'];
$conf['Apartados-Mes'] = ['file' => 'apartadosmes.vw.php'];
// Apartados
