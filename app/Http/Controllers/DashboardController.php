<?php

namespace App\Http\Controllers;

use App\Services\PublisherDashboardService;
use App\Services\TenantDashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PublisherDashboardService $publisherDashboard,
        private readonly TenantDashboardService $tenantDashboard,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // El administrador trabaja desde el panel de revisión (TFG Fig. 32).
        if ($user->hasRole('admin')) {
            return redirect()->route('admin.listings.index');
        }

        // Panel de publicaciones del propietario / inmobiliaria (TFG Fig. 26).
        if ($user->hasAnyRole(['owner', 'agency'])) {
            return Inertia::render('Publisher/Dashboard', $this->publisherDashboard->build(
                $user,
                $request->only(['search', 'status', 'operation'])
            ));
        }

        // Panel del interesado (TFG Fig. 21).
        return Inertia::render('Tenant/Dashboard', $this->tenantDashboard->build($user));
    }
}
