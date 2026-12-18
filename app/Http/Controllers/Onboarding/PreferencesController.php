<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Http\Requests\Preferences\SavePreferencesRequest;
use App\Models\Neighborhood;
use App\Services\Search\SearchPreferenceService;
use App\Support\SearchCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Carga y edición de preferencias de búsqueda del interesado (HU-006, Fig. 20).
 */
class PreferencesController extends Controller
{
    public function __construct(
        private readonly SearchPreferenceService $preferences,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasRole('tenant')) {
            return redirect()->route('home');
        }

        $preference = $user->searchPreference()->first();

        return Inertia::render('Onboarding/Preferences', [
            'neighborhoods'  => Neighborhood::getByCity('Villa Ángela'),
            'preferences'    => $this->preferences->formData($preference),
            'isOnboarding'   => $preference === null,
            'operations'     => SearchCatalog::OPERATIONS,
            'propertyTypes'  => SearchCatalog::PROPERTY_TYPES,
        ]);
    }

    public function store(SavePreferencesRequest $request): RedirectResponse
    {
        $this->preferences->save($request->user(), $request->validated());

        return redirect()
            ->route('dashboard')
            ->with('success', 'Tus preferencias de búsqueda se guardaron.');
    }
}
