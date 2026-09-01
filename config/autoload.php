<?php

declare(strict_types=1);

require_once __DIR__ . '/timezone.php';

/**
 * Registra el autoloader central para las clases del proyecto.
 * Reemplaza la función __autoload() (eliminada en PHP 8).
 * Carga tanto el _model como el _controller asociados a la clase.
 */
spl_autoload_register(static function (string $className): void {
    $modelPath = __DIR__ . '/../model/' . $className . '_model.php';
    $controllerPath = __DIR__ . '/../controller/' . $className . '_controller.php';

    if (is_file($modelPath)) {
        require_once $modelPath;
    }

    if (is_file($controllerPath)) {
        require_once $controllerPath;
    }
});
