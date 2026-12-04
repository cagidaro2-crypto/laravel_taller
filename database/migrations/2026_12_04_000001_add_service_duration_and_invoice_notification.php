<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('servicios', 'duracion_estimada')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->decimal('duracion_estimada', 8, 2)->nullable();
            });
        }
        // Keep historical notification values and allow future notification types.
        Schema::table('notificaciones', function (Blueprint $table) {
            $table->string('tipo', 80)->default('estado_vehiculo_cambio')->change();
        });
    }

    public function down(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->dropColumn('duracion_estimada');
        });
        // Do not narrow tipo: existing invoice notifications must remain valid.
    }
};
