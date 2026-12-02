<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TIPOS = ['estado_orden_cambio', 'estado_vehiculo_cambio', 'orden_completada', 'orden_retrasada'];

    public function up(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            $table->enum('tipo', [...self::TIPOS, 'factura_generada'])->default('estado_vehiculo_cambio')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('notificaciones')->where('tipo', 'factura_generada')->exists()) {
            throw new RuntimeException('Hay notificaciones de facturas que requieren el tipo factura_generada.');
        }

        Schema::table('notificaciones', function (Blueprint $table) {
            $table->enum('tipo', self::TIPOS)->default('estado_vehiculo_cambio')->change();
        });
    }
};
