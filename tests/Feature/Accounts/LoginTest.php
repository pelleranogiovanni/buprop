<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('HU-002.CA1 muestra error con email o contraseña incorrectos', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'incorrecta'])
        ->assertSessionHasErrors('email');

    $this->post(route('login.store'), ['email' => 'nadie@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('HU-002.CA2 un usuario validado accede con credenciales válidas', function () {
    $owner = User::factory()->withoutTwoFactor()->create();
    $owner->assignRole('owner');

    $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])
        ->assertRedirect(config('fortify.home'));

    $this->assertAuthenticatedAs($owner);
});

it('HU-002.CA2 acepta el email sin distinguir mayúsculas', function () {
    $owner = User::factory()->withoutTwoFactor()->create(['email' => 'maria@example.com']);
    $owner->assignRole('owner');

    $this->post(route('login.store'), ['email' => 'Maria@Example.com', 'password' => 'password']);

    $this->assertAuthenticatedAs($owner);
});

it('HU-002.CA3 bloquea a un usuario inactivo e indica cómo reactivar la cuenta', function () {
    $user = User::factory()->withoutTwoFactor()->create(['is_active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['account']);

    expect(session('errors')->first('account'))
        ->toContain('desactivada')
        ->toContain('reactivarla');

    $this->assertGuest();
});

it('HU-002.CA3 cierra la sesión de un usuario desactivado mientras navega', function () {
    $owner = User::factory()->create();
    $owner->assignRole('owner');

    $this->actingAs($owner)->get(route('dashboard'))->assertOk();

    $owner->update(['is_active' => false]);

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['account']);

    $this->assertGuest();
});

it('HU-002.CA3 muestra el email de soporte configurado', function () {
    config(['buprop.support_email' => 'ayuda@buprop.com.ar']);
    $user = User::factory()->withoutTwoFactor()->create(['is_active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect(session('errors')->first('account'))->toContain('ayuda@buprop.com.ar');
});
