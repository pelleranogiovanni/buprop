<?php

namespace App\Services;

use App\Models\ContactRequest;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\Search\SearchPreferenceService;
use App\Support\SearchCatalog;

/**
 * Panel del interesado (TFG Fig. 21): búsqueda rápida, preferencias, propiedades
 * recomendadas (HU-006 CA4) y el seguimiento de consultas y visitas enviadas.
 */
class TenantDashboardService
{
    private const RECENT = 3;

    public function __construct(
        private readonly ListingService $listings,
        private readonly SearchPreferenceService $preferences,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        $preference = $user->searchPreference()->with('neighborhood')->first();

        return [
            'firstName'   => strtok((string) $user->name, ' ') ?: $user->name,
            'preferences' => $preference ? $this->preferences->chips($preference) : null,
            'recommended' => $preference ? $this->listings->getRecommended($preference, 3) : [],
            'contacts'    => $this->recentContacts($user),
            'visits'      => $this->recentVisits($user),
            'examples'    => SearchCatalog::NATURAL_LANGUAGE_EXAMPLES,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentContacts(User $user): array
    {
        return ContactRequest::with(['listing.property', 'listing.publisher'])
            ->where('requester_id', $user->id)
            ->latest()
            ->limit(self::RECENT)
            ->get()
            ->map(fn (ContactRequest $contact) => [
                'id'             => $contact->contact_id,
                'listing_id'     => $contact->listing_id,
                'property_title' => $contact->listing?->property?->title,
                'publisher_name' => $this->publisherName($contact->listing?->publisher),
                'message'        => $contact->message,
                'status'         => $contact->status,
                'created_at'     => $contact->created_at?->toDateString(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentVisits(User $user): array
    {
        return VisitRequest::with(['listing.property', 'listing.publisher'])
            ->where('requester_id', $user->id)
            ->latest()
            ->limit(self::RECENT)
            ->get()
            ->map(fn (VisitRequest $visit) => [
                'id'                  => $visit->visit_id,
                'listing_id'          => $visit->listing_id,
                'property_title'      => $visit->listing?->property?->title,
                'publisher_name'      => $this->publisherName($visit->listing?->publisher),
                'preferred_date'      => $visit->preferred_date?->toDateString(),
                'preferred_time_slot' => $visit->preferred_time_slot,
                'status'              => $visit->status,
            ])
            ->values()
            ->all();
    }

    private function publisherName(?User $publisher): ?string
    {
        if (! $publisher) {
            return null;
        }

        return $publisher->hasRole('agency') && $publisher->business_name ? $publisher->business_name : $publisher->name;
    }
}
