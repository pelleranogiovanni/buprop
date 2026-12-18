<?php

use App\Models\SearchPreference;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Notification::fake();
});

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'first_name'            => 'Lucía',
        'last_name'             => 'Gómez',
        'email'                 => 'lucia@example.com',
        'phone'                 => '+54 9 3735 000000',
        'role'                  => 'tenant',
        'password'              => 'Secreta#2026',
        'password_confirmation' => 'Secreta#2026',
    ], $overrides);
}

it('HU-001.CA1 avisa si el email ya está registrado', function () {
    User::factory()->create(['email' => 'lucia@example.com']);

    $this->post(route('register.store'), registrationPayload())
        ->assertSessionHasErrors(['email' => 'Ya existe una cuenta registrada con este email.']);

    expect(User::count())->toBe(1);
    $this->assertGuest();
});

it('HU-001.CA2 rechaza contraseñas que no cumplen la política de seguridad', function (string $password, string $message) {
    $this->post(route('register.store'), registrationPayload([
        'password'              => $password,
        'password_confirmation' => $password,
    ]))->assertSessionHasErrors(['password' => $message]);

    $this->assertGuest();
})->with([
    'muy corta'          => ['Ab#1', 'La contraseña debe tener al menos 8 caracteres.'],
    'sin mayúscula'      => ['secreta#2026', 'La contraseña debe tener al menos una mayúscula y una minúscula.'],
    'sin número'         => ['Secreta#abcd', 'La contraseña debe tener al menos un número.'],
    'sin carácter especial' => ['Secreta2026', 'La contraseña debe tener al menos un carácter especial.'],
]);

it('HU-001.CA3 crea la cuenta con el rol elegido y sus datos mínimos', function (string $role) {
    $this->post(route('register.store'), registrationPayload(['role' => $role]))
        ->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'lucia@example.com')->sole();

    expect($user->hasRole($role))->toBeTrue()
        ->and($user->name)->toBe('Lucía Gómez')
        ->and($user->phone)->toBe('+54 9 3735 000000')
        ->and($user->business_name)->toBeNull();
})->with(['tenant', 'owner']);

it('HU-001.CA4 pide nombre comercial y CUIT a la inmobiliaria', function () {
    $this->post(route('register.store'), registrationPayload(['role' => 'agency']))
        ->assertSessionHasErrors(['business_name', 'tax_id']);

    $this->post(route('register.store'), registrationPayload([
        'role'           => 'agency',
        'business_name'  => 'Inmobiliaria Centro',
        'tax_id'         => '30-12345678-9',
        'license_number' => 'CPI-1234',
    ]))->assertRedirect(route('verification.notice'));

    $agency = User::where('email', 'lucia@example.com')->sole();

    expect($agency->hasRole('agency'))->toBeTrue()
        ->and($agency->business_name)->toBe('Inmobiliaria Centro')
        ->and($agency->tax_id)->toBe('30-12345678-9')
        ->and($agency->license_number)->toBe('CPI-1234');
});

it('HU-001.CA4 valida el formato del CUIT', function () {
    $this->post(route('register.store'), registrationPayload([
        'role'          => 'agency',
        'business_name' => 'Inmobiliaria Centro',
        'tax_id'        => '12345',
    ]))->assertSessionHasErrors(['tax_id' => 'El CUIT debe tener 11 dígitos (ej. 30-12345678-9).']);
});

it('HU-001.CA5 indica los campos obligatorios de un formulario incompleto', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'phone', 'role', 'password']);

    expect(User::count())->toBe(0);
});

it('HU-001.CA6 envía el correo de validación y la cuenta queda pendiente de activar', function () {
    $this->post(route('register.store'), registrationPayload());

    $user = User::where('email', 'lucia@example.com')->sole();

    Notification::assertSentTo($user, VerifyEmail::class);
    expect($user->hasVerifiedEmail())->toBeFalse();

    // Sin validar, no accede a funciones que requieren cuenta activa.
    $this->actingAs($user)->get(route('onboarding.preferences'))
        ->assertRedirect(route('verification.notice'));
});

it('HU-001.CA6 activa la cuenta con el enlace y lleva al interesado a cargar preferencias', function () {
    $user = User::factory()->unverified()->create();
    $user->assignRole('tenant');

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id'   => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)
        ->assertRedirect(route('onboarding.preferences', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('lleva al interesado con preferencias al listado después de validar', function () {
    $user = User::factory()->unverified()->create();
    $user->assignRole('tenant');
    SearchPreference::create(['user_id' => $user->id, 'operation_type' => 'rent']);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id'   => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)
        ->assertRedirect(route('properties.index', absolute: false).'?verified=1');
});
