<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeUserRoleRequest;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Services\Admin\UserPanelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestión de usuarios y roles del administrador (HU-003, TFG Fig. 35).
 */
class UserManagementController extends Controller
{
    public function __construct(
        private readonly UserPanelService $panel,
        private readonly UserManagementService $users,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Users/Index', [
            ...$this->panel->index($request->only(UserPanelService::FILTERS)),
            'selectedUser' => null,
        ]);
    }

    /**
     * Misma pantalla, con el modal de detalle del usuario abierto.
     */
    public function show(Request $request, User $user): Response
    {
        return Inertia::render('Admin/Users/Index', [
            ...$this->panel->index($request->only(UserPanelService::FILTERS)),
            'selectedUser' => $this->panel->detail($user),
        ]);
    }

    public function updateRole(ChangeUserRoleRequest $request, User $user): RedirectResponse
    {
        $from = $this->users->roleOf($user);
        $this->users->changeRole($user, $request->validated('role'), $request->user(), $request->safe()->only(['business_name', 'tax_id']));

        return back()->with('userUpdated', [
            'type' => 'role',
            'name' => $user->name,
            'from' => $from,
            'to'   => $request->validated('role'),
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $validated['is_active'];

        $this->users->setActive($user, $active, $request->user());

        return back()->with('userUpdated', [
            'type' => $active ? 'reactivated' : 'deactivated',
            'name' => $user->name,
        ]);
    }
}
