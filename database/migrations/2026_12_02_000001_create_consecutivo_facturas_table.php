<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consecutivo_facturas', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('ultimo');
        });

        $ultimo = 0;
        foreach (DB::table('facturas')->lazyById(500, 'id_factura') as $factura) {
            if (preg_match('/^F-([0-9]+)$/D', $factura->numero_factura, $partes)) {
                $ultimo = max($ultimo, (int) $partes[1]);
            }
        }

        DB::table('consecutivo_facturas')->insert(['id' => 1, 'ultimo' => $ultimo]);
    }

    public function down(): void
    {
        Schema::dropIfExists('consecutivo_facturas');
    }
};
