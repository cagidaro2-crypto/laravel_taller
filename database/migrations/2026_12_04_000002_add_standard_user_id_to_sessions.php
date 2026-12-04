<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });

            return;
        }

        if (! Schema::hasColumn('sessions', 'user_id')) {
            Schema::table('sessions', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            });
        }

        if (Schema::hasColumn('sessions', 'id_usuario')) {
            DB::table('sessions')->whereNull('user_id')->whereNotNull('id_usuario')
                ->update(['user_id' => DB::raw('id_usuario')]);
        }
    }

    public function down(): void
    {
        // Keep the compatibility column: removing it breaks database sessions,
        // including installations that already had user_id before this migration.
    }
};
