<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectListingRequest;
use App\Http\Requests\Admin\SuspendListingRequest;
use App\Models\Listing;
use App\Services\Moderation\ListingModerationService;
use App\Services\Moderation\ModerationPanelService;
use App\Support\ListingTerms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Panel de revisión de publicaciones del administrador (HU-005).
 */
class ListingModerationController extends Controller
{
    public function __construct(
        private readonly ModerationPanelService $panel,
        private readonly ListingModerationService $moderation,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Listings/Index', $this->panel->index(
            $request->only(ModerationPanelService::FILTERS)
        ));
    }

    public function show(Listing $listing): Response
    {
        return Inertia::render('Admin/Listings/Show', [
            'listing' => $this->panel->detail($listing),
            'options' => [
                'required_documents'    => ListingTerms::REQUIRED_DOCUMENTS,
                'payment_methods'       => ListingTerms::PAYMENT_METHODS,
                'services_included'     => ListingTerms::SERVICES_INCLUDED,
                'allowed_uses'          => ListingTerms::ALLOWED_USES,
                'availability_statuses' => ListingTerms::AVAILABILITY_STATUSES,
            ],
        ]);
    }

    public function approve(Request $request, Listing $listing): RedirectResponse
    {
        $this->moderation->approve($listing, $request->user());

        return redirect()
            ->route('admin.listings.show', $listing)
            ->with('moderationResult', Listing::STATUS_PUBLISHED);
    }

    public function reject(RejectListingRequest $request, Listing $listing): RedirectResponse
    {
        $this->moderation->reject($listing, $request->user(), $request->validated('reason'));

        return redirect()
            ->route('admin.listings.show', $listing)
            ->with('moderationResult', Listing::STATUS_REJECTED);
    }

    public function suspend(SuspendListingRequest $request, Listing $listing): RedirectResponse
    {
        $this->moderation->suspend($listing, $request->user(), $request->validated('reason'));

        return redirect()
            ->route('admin.listings.show', $listing)
            ->with('moderationResult', 'suspended');
    }
}
