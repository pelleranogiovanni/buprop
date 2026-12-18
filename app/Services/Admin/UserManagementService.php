<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Support\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cambios de rol y de estado hechos por un administrador (HU-003).
 */
class UserManagementService
{
    public const ROLES = ['tenant', 'owner', 'agency', 'admin'];

    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @param  array{business_name?: ?string, tax_id?: ?string}  $agencyData
     */
    public function changeRole(User $user, string $role, User $admin, array $agencyData = []): User
    {
        $current = $this->roleOf($user);

        // Por seguridad, un admin no puede quitarse su propio rol (Pencil, Usuarios – Modales).
        if ($user->is($admin) && $role !== 'admin') {
            throw ValidationException::withMessages([
                'role' => 'Por seguridad, no podés quitar tu propio rol de administrador.',
            ]);
        }

        if ($current === $role) {
            throw ValidationException::withMessages(['role' => 'El usuario ya tiene ese rol.']);
        }

        DB::transaction(function () use ($user, $role, $agencyData) {
            if ($role === 'agency') {
                $user->fill(array_filter([
                    'business_name' => $agencyData['business_name'] ?? null,
                    'tax_id'        => $agencyData['tax_id'] ?? null,
                ], fn ($value) => filled($value)))->save();
            }

            $user->syncRoles([$role]);
        });

        $this->audit->record($admin, $user, AuditLog::ROLE_CHANGED, ['from' => $current, 'to' => $role]);

        return $user->refresh();
    }

    public function setActive(User $user, bool $active, User $admin): User
    {
        if ($user->is($admin) && ! $active) {
            throw ValidationException::withMessages([
                'is_active' => 'No podés desactivar tu propia cuenta.',
            ]);
        }

        if ((bool) $user->is_active === $active) {
            throw ValidationException::withMessages([
                'is_active' => $active ? 'La cuenta ya está activa.' : 'La cuenta ya está desactivada.',
            ]);
        }

        $user->forceFill(['is_active' => $active])->save();

        // La sesión abierta se cierra en el próximo request (EnsureUserIsActive).
        $this->audit->record($admin, $user, $active ? AuditLog::REACTIVATED : AuditLog::DEACTIVATED, [
            'from' => $active ? 'inactive' : 'active',
            'to'   => $active ? 'active' : 'inactive',
        ]);

        return $user->refresh();
    }

    public function roleOf(User $user): ?string
    {
        return $user->getRoleNames()->first();
    }
}
