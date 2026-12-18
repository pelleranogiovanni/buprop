<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alinea search_preferences.operation_type con el DER del TFG (Tabla 33), donde
 * figura como opcional: permite "Ambas" o no elegir operación (HU-006 CA3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_preferences', function (Blueprint $table) {
            $table->string('operation_type', 10)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('search_preferences')->whereNull('operation_type')->update(['operation_type' => 'rent']);

        Schema::table('search_preferences', function (Blueprint $table) {
            $table->string('operation_type', 10)->nullable(false)->change();
        });
    }
};
