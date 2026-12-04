<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin\Rol;
use App\Models\Admin\EstadoOt;
use App\Models\Tecnico\EstadoVehiculo;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Administrador', 'Técnico', 'Cliente'] as $nombre) {
            Rol::firstOrCreate(['nombre_rol' => $nombre]);
        }
        foreach (['Pendiente', 'En proceso', 'En espera', 'Terminado', 'Entregado', 'Cancelado'] as $nombre) {
            EstadoOt::firstOrCreate(['nombre' => $nombre]);
        }
        foreach (['Recibido', 'En proceso', 'Terminado', 'Entregado'] as $nombre) {
            EstadoVehiculo::firstOrCreate(['nombre_estado' => $nombre]);
        }
    }
}
