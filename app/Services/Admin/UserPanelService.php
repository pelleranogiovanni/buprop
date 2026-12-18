<?php

namespace App\Services\Admin;

use App\Models\Listing;
use App\Models\User;
use App\Support\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/**
 * Datos de la pantalla de usuarios y roles (TFG Fig. 35).
 */
class UserPanelService
{
    public const FILTERS = ['search', 'role', 'status'];

    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function index(array $filters): array
    {
        return [
            'stats'   => $this->stats(),
            'users'   => $this->users($filters),
            'filters' => collect(self::FILTERS)->mapWithKeys(fn ($key) => [$key => (string) ($filters[$key] ?? '')])->all(),
        ];
    }

    /**
     * @return array{total: int, tenants: int, publishers: int, admins: int}
     */
    public function stats(): array
    {
        $count = fn (array $roles) => User::role($roles)->count();

        return [
            'total'      => User::count(),
            'tenants'    => $count(['tenant']),
            'publishers' => $count(['owner', 'agency']),
            'admins'     => $count(['admin']),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function users(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $role = $filters['role'] ?? null;
        $status = $filters['status'] ?? null;

        return User::query()
            ->with('roles')
            ->withCount('listings')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $term = '%'.mb_strtolower($search).'%';
                $query->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(business_name) LIKE ?', [$term]);
            }))
            ->when(in_array($role, UserManagementService::ROLES, true) && Role::where('name', $role)->exists(), fn (Builder $query) => $query->role($role))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => $this->row($user));
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(User $user): array
    {
        $user->loadMissing('roles')->loadCount([
            'listings',
            'contactRequests',
            'visitRequests',
            'listings as active_listings_count' => fn (Builder $query) => $query->where('moderation_status', Listing::STATUS_PUBLISHED),
        ]);

        return [
            ...$this->row($user),
            'phone'                 => $user->phone,
            'business_name'         => $user->business_name,
            'tax_id'                => $user->tax_id,
            'contact_requests_count' => $user->contact_requests_count,
            'visit_requests_count'  => $user->visit_requests_count,
            'active_listings_count' => $user->active_listings_count,
            'history'               => $this->audit->forUser($user)->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(User $user): array
    {
        $role = $user->roles->first()?->name;

        return [
            'id'             => $user->id,
            'name'           => $role === 'agency' && $user->business_name ? $user->business_name : $user->name,
            'contact_name'   => $user->name,
            'email'          => $user->email,
            'role'           => $role,
            'is_active'      => (bool) $user->is_active,
            'created_at'     => $user->created_at?->toDateString(),
            'listings_count' => in_array($role, ['owner', 'agency'], true) ? (int) $user->listings_count : null,
        ];
    }
}
