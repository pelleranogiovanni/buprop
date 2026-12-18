<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Auditoría interna de cambios de rol y estado de usuarios (HU-003 CA4):
 * quién (admin), cuándo (fecha y hora) y qué cambió.
 *
 * Se escribe una línea JSON por evento en config('buprop.audit_log_path'),
 * sin agregar tablas al DER del TFG.
 */
class AuditLog
{
    public const ROLE_CHANGED = 'role_changed';

    public const DEACTIVATED = 'deactivated';

    public const REACTIVATED = 'reactivated';

    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(User $admin, User $user, string $action, array $changes = []): void
    {
        $path = $this->path();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $entry = [
            'at'         => now()->toIso8601String(),
            'admin_id'   => $admin->id,
            'admin_name' => $admin->name,
            'user_id'    => $user->id,
            'user_email' => $user->email,
            'action'     => $action,
            'changes'    => $changes,
        ];

        file_put_contents($path, json_encode($entry, JSON_UNESCAPED_UNICODE).PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * Historial de un usuario, del más nuevo al más viejo.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function forUser(User $user, int $limit = 20): Collection
    {
        $path = $this->path();

        if (! is_file($path)) {
            return collect();
        }

        return collect(file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn (string $line) => json_decode($line, true))
            ->filter(fn ($entry) => is_array($entry) && (int) ($entry['user_id'] ?? 0) === (int) $user->id)
            ->reverse()
            ->take($limit)
            ->values();
    }

    private function path(): string
    {
        return (string) config('buprop.audit_log_path');
    }
}
