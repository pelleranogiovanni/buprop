<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

it('genera enlaces https cuando el proxy recibe la visita por https', function () {
    Route::get('/_test/url', fn () => ['url' => url('/login'), 'ip' => request()->ip()]);

    $this->get('/_test/url', [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-For' => '203.0.113.7',
    ])->assertJson(['url' => 'https://'.parse_url(config('app.url'), PHP_URL_HOST).'/login', 'ip' => '203.0.113.7']);
});

it('ignora un X-Forwarded-Host enviado por el visitante', function () {
    Route::get('/_test/url', fn () => ['url' => url('/login')]);

    $this->get('/_test/url', ['X-Forwarded-Host' => 'malicioso.example'])
        ->assertJson(['url' => config('app.url').'/login']);
});

it('no carga usuarios de prueba en producción sin una contraseña propia', function (?string $password) {
    app()->detectEnvironment(fn () => 'production');
    config(['buprop.demo_password' => $password]);

    expect(fn () => app(DatabaseSeeder::class)->setContainer(app())->run())
        ->toThrow(RuntimeException::class, 'BUPROP_DEMO_PASSWORD');
    expect(User::count())->toBe(0);
    // Sin datos a medias: se puede corregir el .env y volver a correrlo.
    $this->assertDatabaseEmpty('cities');
})->with([null, '', 'password']);

it('usa la contraseña configurada para todos los usuarios de prueba', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['buprop.demo_password' => 'una-clave-de-prueba-larga']);

    app(DatabaseSeeder::class)->setContainer(app())->run();

    expect(User::count())->toBe(6);
    User::all()->each(fn (User $user) => expect(Hash::check('una-clave-de-prueba-larga', $user->password))->toBeTrue());
});

it('mantiene la contraseña "password" fuera de producción', function () {
    config(['buprop.demo_password' => null]);

    $this->seed();

    expect(Hash::check('password', User::firstWhere('email', 'juan@example.com')->password))->toBeTrue();
});
