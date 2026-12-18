<?php

use App\Models\User;
use App\Support\AuditLog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->auditPath = sys_get_temp_dir().'/buprop-audit-'.uniqid().'.log';
    config(['buprop.audit_log_path' => $this->auditPath]);

    $this->admin = User::factory()->create(['name' => 'Admin BuProp']);
    $this->admin->assignRole('admin');
});

afterEach(function () {
    @unlink($this->auditPath);
});

function userWithRole(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

function auditEntries(): array
{
    $path = config('buprop.audit_log_path');

    return is_file($path)
        ? array_map(fn ($line) => json_decode($line, true), file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
        : [];
}

it('lista los usuarios con filtros por rol, estado y búsqueda (Fig. 35)', function () {
    userWithRole('tenant', ['name' => 'Giovanni Pellerano', 'email' => 'gio@example.com']);
    userWithRole('agency', ['name' => 'Ana', 'business_name' => 'Inmobiliaria Centro']);
    userWithRole('owner', ['name' => 'Carlos López', 'is_active' => false]);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->where('stats', ['total' => 4, 'tenants' => 1, 'publishers' => 2, 'admins' => 1])
            ->has('users.data', 4));

    $names = fn (array $filters) => collect(
        $this->get(route('admin.users.index', $filters))->viewData('page')['props']['users']['data']
    )->pluck('name')->sort()->values()->all();

    expect($names(['role' => 'agency']))->toBe(['Inmobiliaria Centro'])
        ->and($names(['status' => 'inactive']))->toBe(['Carlos López'])
        ->and($names(['search' => 'gio@']))->toBe(['Giovanni Pellerano'])
        ->and($names(['search' => 'centro']))->toBe(['Inmobiliaria Centro']);
});

it('HU-003.CA1 el admin asigna o cambia el rol de un usuario', function () {
    $user = userWithRole('tenant');

    $this->actingAs($this->admin)
        ->put(route('admin.users.role', $user), ['role' => 'owner'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('userUpdated.to', 'owner');

    expect($user->refresh()->getRoleNames()->all())->toBe(['owner']);

    // Pasar a inmobiliaria pide el nombre comercial si no lo tiene.
    $this->put(route('admin.users.role', $user), ['role' => 'agency'])
        ->assertSessionHasErrors(['business_name' => 'Para pasar a inmobiliaria, ingresá el nombre comercial.']);

    $this->put(route('admin.users.role', $user), ['role' => 'agency', 'business_name' => 'Inmobiliaria Norte', 'tax_id' => '30-12345678-9'])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->hasRole('agency'))->toBeTrue()
        ->and($user->business_name)->toBe('Inmobiliaria Norte')
        ->and($user->getRoleNames())->toHaveCount(1);

    $this->put(route('admin.users.role', $user), ['role' => 'superuser'])->assertSessionHasErrors('role');
});

it('HU-003.CA1 el admin no puede quitarse su propio rol de administrador', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.role', $this->admin), ['role' => 'tenant'])
        ->assertSessionHasErrors(['role' => 'Por seguridad, no podés quitar tu propio rol de administrador.']);

    expect($this->admin->refresh()->hasRole('admin'))->toBeTrue();
});

it('HU-003.CA2 desactivar deja la cuenta inactiva, cierra la sesión y bloquea el login', function () {
    $user = userWithRole('owner', ['email' => 'carlos@example.com']);

    $this->actingAs($this->admin)
        ->put(route('admin.users.status', $user), ['is_active' => false])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('userUpdated.type', 'deactivated');

    expect($user->refresh()->is_active)->toBeFalse();

    // La sesión abierta del usuario se cierra en el próximo request.
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => 'carlos@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('account');
    $this->assertGuest();
});

it('HU-003.CA2 el admin no puede desactivar su propia cuenta', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.status', $this->admin), ['is_active' => false])
        ->assertSessionHasErrors('is_active');

    expect($this->admin->refresh()->is_active)->toBeTrue();
});

it('HU-003.CA3 reactivar devuelve el acceso', function () {
    $user = userWithRole('tenant', ['email' => 'lucia@example.com', 'is_active' => false]);

    $this->actingAs($this->admin)
        ->put(route('admin.users.status', $user), ['is_active' => true])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->is_active)->toBeTrue();

    auth()->logout();
    $this->post(route('login.store'), ['email' => 'lucia@example.com', 'password' => 'password'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

it('HU-003.CA4 cada cambio de rol o estado queda auditado con admin, fecha y hora y cambio', function () {
    $this->travelTo(now()->setDate(2026, 12, 18)->setTime(10, 30));
    $user = userWithRole('tenant');

    $this->actingAs($this->admin)->put(route('admin.users.role', $user), ['role' => 'owner']);
    $this->put(route('admin.users.status', $user), ['is_active' => false]);
    $this->put(route('admin.users.status', $user), ['is_active' => true]);

    $entries = auditEntries();
    expect($entries)->toHaveCount(3)
        ->and($entries[0])->toMatchArray([
            'admin_id' => $this->admin->id,
            'admin_name' => 'Admin BuProp',
            'user_id' => $user->id,
            'action' => AuditLog::ROLE_CHANGED,
            'changes' => ['from' => 'tenant', 'to' => 'owner'],
        ])
        ->and($entries[0]['at'])->toStartWith('2026-12-18T10:30')
        ->and($entries[1]['action'])->toBe(AuditLog::DEACTIVATED)
        ->and($entries[2]['action'])->toBe(AuditLog::REACTIVATED);

    // Un intento rechazado no se audita.
    $this->put(route('admin.users.role', $this->admin), ['role' => 'tenant']);
    expect(auditEntries())->toHaveCount(3);

    // El historial se ve en el detalle del usuario.
    $this->get(route('admin.users.show', $user))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedUser.id', $user->id)
            ->has('selectedUser.history', 3)
            ->where('selectedUser.history.0.action', AuditLog::REACTIVATED));
});

it('sólo el administrador gestiona usuarios', function () {
    $target = userWithRole('tenant');

    foreach (['tenant', 'owner', 'agency'] as $role) {
        $user = userWithRole($role);
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->put(route('admin.users.role', $target), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($user)->put(route('admin.users.status', $target), ['is_active' => false])->assertForbidden();
    }

    expect($target->refresh()->hasRole('tenant'))->toBeTrue()
        ->and($target->is_active)->toBeTrue()
        ->and(auditEntries())->toBe([]);
});
