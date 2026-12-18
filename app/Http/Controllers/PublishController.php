<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Models\Listing;
use App\Models\Neighborhood;
use App\Services\ListingPublicationService;
use App\Support\ListingTerms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Alta y edición de publicaciones (HU-004).
 */
class PublishController extends Controller
{
    public function __construct(
        private readonly ListingPublicationService $publicationService
    ) {}

    public function create(): Response
    {
        return Inertia::render('Listings/Form', [
            ...$this->formOptions(),
            'listing' => null,
        ]);
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        $listing = $this->publicationService->publish(
            $request->safe()->except('images'),
            $request->file('images', []),
            $request->user()
        );

        return $this->submittedRedirect($listing);
    }

    public function edit(Listing $listing): Response
    {
        Gate::authorize('update', $listing);

        return Inertia::render('Listings/Form', [
            ...$this->formOptions(),
            'listing' => $this->publicationService->formData($listing),
        ]);
    }

    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        $listing = $this->publicationService->update(
            $listing,
            $request->safe()->except(['images', 'removed_image_ids', 'cover_image']),
            $request->file('images', []),
            (array) $request->input('removed_image_ids', []),
            $request->input('cover_image')
        );

        // Sólo cambió la disponibilidad: sigue publicada, sin pasar por revisión.
        if ($listing->moderation_status === Listing::STATUS_PUBLISHED) {
            return redirect()
                ->route('dashboard')
                ->with('success', 'Actualizaste la disponibilidad de "'.$listing->property->title.'". La publicación sigue visible.');
        }

        return $this->submittedRedirect($listing);
    }

    private function submittedRedirect(Listing $listing): RedirectResponse
    {
        return redirect()
            ->route('dashboard')
            ->with('submittedListing', [
                'listing_id' => $listing->listing_id,
                'title'      => $listing->property->title,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $user = request()->user();
        $isAgency = $user->hasRole('agency');

        return [
            'publisher'     => [
                'is_agency' => $isAgency,
                'label'     => $isAgency ? ($user->business_name ?: $user->name) : $user->name,
            ],
            'neighborhoods' => Neighborhood::getByCity('Villa Ángela'),
            'options'       => [
                'required_documents'    => ListingTerms::REQUIRED_DOCUMENTS,
                'payment_methods'       => ListingTerms::PAYMENT_METHODS,
                'services_included'     => ListingTerms::SERVICES_INCLUDED,
                'allowed_uses'          => ListingTerms::ALLOWED_USES,
                'availability_statuses' => ListingTerms::AVAILABILITY_STATUSES,
            ],
        ];
    }
}
