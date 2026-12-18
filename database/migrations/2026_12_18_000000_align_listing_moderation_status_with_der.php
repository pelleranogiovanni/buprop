<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migración de datos (no cambia la estructura): alinea los valores de
 * listings.moderation_status con el DER del TFG (Tabla 36):
 * draft, in_review, published, rejected.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('listings')->where('moderation_status', 'pending')->update(['moderation_status' => 'in_review']);
        DB::table('listings')->where('moderation_status', 'approved')->update(['moderation_status' => 'published']);
    }

    public function down(): void
    {
        DB::table('listings')->where('moderation_status', 'in_review')->update(['moderation_status' => 'pending']);
        DB::table('listings')->where('moderation_status', 'published')->update(['moderation_status' => 'approved']);
    }
};
