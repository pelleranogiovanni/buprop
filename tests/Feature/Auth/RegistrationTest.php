<?php

use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '+54 9 3735 000000',
        'role' => 'owner',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('home', absolute: false));
});

test('new tenants are sent to load their search preferences', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test Tenant',
        'email' => 'tenant@example.com',
        'phone' => '+54 9 3735 000000',
        'role' => 'tenant',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('onboarding.preferences', absolute: false));
});
