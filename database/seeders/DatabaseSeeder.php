<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Todo o nada: si un seeder falla, se puede corregir y volver a correr sin duplicar.
        DB::transaction(fn () => $this->call([
            RolesAndPermissionsSeeder::class,
            LocationSeeder::class,
            UserSeeder::class,
            PropertySeeder::class,
        ]));
    }
}
