<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sessions', 'id_usuario') && !Schema::hasColumn('sessions', 'user_id')) {
            Schema::table('sessions', fn (Blueprint $table) => $table->renameColumn('id_usuario', 'user_id'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sessions', 'user_id') && !Schema::hasColumn('sessions', 'id_usuario')) {
            Schema::table('sessions', fn (Blueprint $table) => $table->renameColumn('user_id', 'id_usuario'));
        }
    }
};
