<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make($this->demoPassword());

        // Get Villa Ángela city ID
        $villaAngelaCityId = DB::table('cities')->where('name', 'Villa Ángela')->first()->city_id;
        
        // Admin user
        $admin = User::create([
            'name' => 'Admin Sistema',
            'email' => 'admin@buprop.com',
            'password' => $password,
            'phone' => '+54 364 1234-5678',
            'city_id' => $villaAngelaCityId,
            'occupation' => 'Administrador del Sistema',
            'verification_status' => 'verified',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');
        $admin->markEmailAsVerified();

        // Owner user
        $owner = User::create([
            'name' => 'María Propietaria',
            'email' => 'maria@example.com',
            'password' => $password,
            'phone' => '+54 364 2345-6789',
            'city_id' => $villaAngelaCityId,
            'birth_date' => '1980-05-15',
            'occupation' => 'Contadora',
            'bio' => 'Propietaria de varios inmuebles en Villa Ángela.',
            'verification_status' => 'verified',
            'is_active' => true,
        ]);
        $owner->assignRole('owner');
        $owner->markEmailAsVerified();

        // Agency user
        $agency = User::create([
            'name' => 'Carlos Inmobiliaria',
            'email' => 'carlos@inmobiliaria.com',
            'password' => $password,
            'phone' => '+54 364 3456-7890',
            'city_id' => $villaAngelaCityId,
            'birth_date' => '1975-08-22',
            'occupation' => 'Corredor Inmobiliario',
            'business_name' => 'Inmobiliaria Villa Ángela',
            'tax_id' => '20-12345678-9',
            'license_number' => 'CPI-VA-001',
            'verification_status' => 'verified',
            'is_active' => true,
        ]);
        $agency->assignRole('agency');
        $agency->markEmailAsVerified();

        // Tenant users (varios inquilinos)
        $tenants = [
            [
                'name' => 'Juan Inquilino',
                'email' => 'juan@example.com',
                'phone' => '+54 364 4567-8901',
                'occupation' => 'Desarrollador de Software',
                'birth_date' => '1990-03-10',
            ],
            [
                'name' => 'Ana Buscadora',
                'email' => 'ana@example.com',
                'phone' => '+54 364 5678-9012',
                'occupation' => 'Profesora',
                'birth_date' => '1985-11-28',
            ],
            [
                'name' => 'Luis Estudiante',
                'email' => 'luis@example.com',
                'phone' => '+54 364 6789-0123',
                'occupation' => 'Estudiante Universitario',
                'birth_date' => '1998-07-03',
            ],
        ];

        foreach ($tenants as $tenantData) {
            $tenant = User::create([
                'name' => $tenantData['name'],
                'email' => $tenantData['email'],
                'password' => $password,
                'phone' => $tenantData['phone'],
                'city_id' => $villaAngelaCityId,
                'birth_date' => $tenantData['birth_date'],
                'occupation' => $tenantData['occupation'],
                'bio' => 'Buscando alquilar en Villa Ángela.',
                'is_active' => true,
            ]);
            $tenant->assignRole('tenant');
            $tenant->markEmailAsVerified();
        }
    }

    /**
     * En local es "password". En producción el sitio es público, así que hay que definirla.
     */
    private function demoPassword(): string
    {
        $password = (string) config('buprop.demo_password');

        if (app()->isProduction() && mb_strlen($password) < 12) {
            throw new RuntimeException('Definí BUPROP_DEMO_PASSWORD (12 caracteres o más) antes de cargar los usuarios de prueba.');
        }

        return $password !== '' ? $password : 'password';
    }
}
