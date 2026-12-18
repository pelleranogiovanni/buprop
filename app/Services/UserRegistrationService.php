<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class UserRegistrationService
{
    /**
     * Crea la cuenta con su rol y dispara el correo de validación (HU-001).
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $isAgency = $data['role'] === 'agency';

            $user = User::create([
                'name'                => trim($data['first_name'].' '.$data['last_name']),
                'email'               => $data['email'],
                'password'            => $data['password'],
                'phone'               => $data['phone'],
                'business_name'       => $isAgency ? $data['business_name'] : null,
                'tax_id'              => $isAgency ? $data['tax_id'] : null,
                'license_number'      => $isAgency ? ($data['license_number'] ?? null) : null,
                'verification_status' => 'pending',
                'is_active'           => true,
            ]);

            $user->assignRole($data['role']);

            return $user;
        });

        // Laravel envía el correo de verificación al escuchar este evento.
        event(new Registered($user));

        return $user;
    }
}
