<?php

namespace App\Services;

use App\Models\User;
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
        private readonly ContactRequestService $contacts,
        private readonly VisitRequestService $visits,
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
            'contacts'    => $this->contacts->recent($this->contacts->sentQuery($user), self::RECENT),
            'visits'      => $this->visits->recent($this->visits->sentQuery($user), self::RECENT),
            'examples'    => SearchCatalog::NATURAL_LANGUAGE_EXAMPLES,
        ];
    }
}
