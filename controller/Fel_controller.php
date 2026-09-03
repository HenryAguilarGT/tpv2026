<?php

declare(strict_types=1);

class Fel
{
    public function Obtener_Configuracion(): array
    {
        return FelModel::Obtener_Configuracion();
    }

    public function Esta_Habilitado(): bool
    {
        return FelModel::Esta_Habilitado();
    }

    public function Guardar_Configuracion(array $datos): array
    {
        return FelModel::Guardar_Configuracion($datos);
    }
}

