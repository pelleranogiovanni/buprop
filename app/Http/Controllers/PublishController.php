<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Models\Neighborhood;
use App\Services\ListingPublicationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PublishController extends Controller
{
    public function __construct(
        private readonly ListingPublicationService $publicationService
    ) {}

    public function create(): Response
    {
        return Inertia::render('Publish/Create', [
            'neighborhoods' => Neighborhood::getByCity('Villa Ángela'),
        ]);
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $this->publicationService->publish(
            $request->safe()->except('images'),
            $request->file('images', []),
            $request->user()
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Propiedad publicada exitosamente. Está pendiente de moderación.');
    }
}
