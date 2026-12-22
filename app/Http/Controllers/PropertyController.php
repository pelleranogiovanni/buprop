<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Neighborhood;
use App\Models\SearchPreference;
use App\Services\ListingService;
use App\Services\Search\NaturalLanguageSearchService;
use App\Services\Search\SearchFilters;
use App\Support\SearchCatalog;
use App\Support\ListingTerms;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function __construct(
        private readonly ListingService $listingService,
        private readonly NaturalLanguageSearchService $naturalLanguage,
    ) {}

    /**
     * Resultados de búsqueda (Fig. 14): filtros (HU-007) y lenguaje natural (HU-008).
     *
     * "q" es la frase de la barra de búsqueda: se interpreta y sus criterios se
     * convierten en filtros. Los filtros que el usuario elige a mano pisan a los
     * interpretados, y las preferencias guardadas sólo ordenan (HU-006 CA5).
     */
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));
        $manual = SearchFilters::normalize($request->query());
        $interpretation = null;
        $criteria = $manual;

        if ($query !== '') {
            $interpretation = $this->naturalLanguage->interpret($query);
            $criteria = [...$interpretation['criteria'], ...$manual];

            // Si no se pudo interpretar, se busca la frase como texto (y se avisa, CA4).
            if (! $interpretation['understood']) {
                $criteria['q'] = $query;
            }
        }

        $preference = $this->tenantPreference($request);
        $sort = $request->query('sort');
        if (! is_string($sort) || ! array_key_exists($sort, SearchCatalog::SORTS)) {
            $sort = $preference ? 'relevance' : 'newest';
        }

        return Inertia::render('Properties/Index', [
            'listings'       => $this->listingService->search($criteria, $preference, $sort),
            'neighborhoods'  => Neighborhood::getByCity('Villa Ángela'),
            'filters'        => [...array_diff_key($criteria, ['q' => true]), 'q' => $query ?: null, 'sort' => $sort],
            'chips'          => SearchFilters::chips($criteria),
            'interpretation' => $interpretation ? [
                'understood' => $interpretation['understood'],
                'source'     => $interpretation['source'],
                'examples'   => $interpretation['understood'] ? [] : SearchCatalog::NATURAL_LANGUAGE_EXAMPLES,
            ] : null,
            'maxListedPrice' => (float) Listing::available()->max('price'),
            'hasPreferences' => $preference !== null,
            'sorts'          => SearchCatalog::SORTS,
            'auth'           => [
                'user' => auth()->check() ? auth()->user()->load('roles') : null,
            ],
        ]);
    }

    public function show(string $listingId): Response
    {
        $listing = Listing::with([
            'property.city',
            'property.neighborhood',
            'property.owner',
            'property.images',
            'publisher.roles',
        ])
            ->where('listing_id', $listingId)
            ->firstOrFail();

        // Sólo las publicaciones aprobadas y disponibles son públicas; quien la publicó
        // (o un administrador) puede verla en cualquier estado como vista previa.
        // Una publicada pero reservada o no disponible se sigue viendo, con el aviso
        // correspondiente (HU-009 CA3), aunque ya no aparece en las búsquedas.
        $isPublic = $listing->moderation_status === Listing::STATUS_PUBLISHED;
        $user = auth()->user();
        $canPreview = $user && ((int) $user->id === (int) $listing->publisher_id || $user->hasRole('admin'));
        abort_unless($isPublic || $canPreview, 404);

        $publisher = $listing->publisher;
        $isAgency = $publisher->hasRole('agency');

        return Inertia::render('PropertyDetail', [
            'property' => [
                'listing_id'        => $listing->listing_id,
                'operation_type'    => $listing->operation_type,
                'price'             => $listing->price,
                'currency'          => $listing->currency,
                'availability_status' => $listing->availability_status,
                'allow_messages'    => $listing->allow_messages,
                'moderation_status' => $listing->moderation_status,
                'requirements'      => $listing->requirementsText(),
                'requirements_list' => ListingTerms::requirementsList($listing->requirements),
                'conditions'        => $listing->conditionsText(),
                'availability_notes' => $listing->conditions['availability_notes'],
                'allows_pets'       => $listing->allows_pets,
                'allows_children'   => $listing->allows_children,
                'available_from'    => $listing->available_from,
                'published_at'      => $listing->published_at,
                'updated_at'        => $listing->updated_at,
                'property_type'     => $listing->property->property_type,
                'title'             => $listing->property->title,
                'description'       => $listing->property->description,
                'address'           => $listing->property->address,
                'map_url'           => $listing->property->map_url,
                'latitude'          => $listing->property->latitude,
                'longitude'         => $listing->property->longitude,
                'bedrooms'          => $listing->property->bedrooms,
                'bathrooms'         => $listing->property->bathrooms,
                'rooms'             => $listing->property->rooms,
                'covered_m2'        => $listing->property->covered_m2,
                'total_m2'          => $listing->property->total_m2,
                'has_patio'         => $listing->property->has_patio,
                'has_garage'        => $listing->property->has_garage,
                'amenities'         => $listing->property->amenities,
                'city_name'         => $listing->property->city->name,
                'neighborhood_name' => $listing->property->neighborhood?->name,
                'owner_name'        => $listing->property->owner->name,
                'publisher_name'    => $isAgency && $publisher->business_name
                    ? $publisher->business_name
                    : $publisher->name,
                'publisher_type'    => $isAgency ? 'agency' : 'owner',
                'publisher_verified' => $publisher->verification_status === 'verified',
                'images'            => $listing->property->images
                    ->map(fn ($image) => [
                        'url'        => $image->url,
                        'is_cover'   => $image->is_cover,
                        'sort_order' => $image->sort_order,
                    ])
                    ->sortBy('sort_order')
                    ->values()
                    ->toArray(),
            ],
            'isPreview'         => ! $isPublic,
            'isAvailable'       => $listing->availability_status === 'available',
            'availabilityLabel' => ListingTerms::AVAILABILITY_STATUSES[$listing->availability_status] ?? $listing->availability_status,
            'similarProperties' => $this->listingService->getSimilar($listing, 3),
            'canRequestVisit'   => auth()->check() && auth()->user()->hasRole('tenant'),
        ]);
    }

    private function tenantPreference(Request $request): ?SearchPreference
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('tenant')) {
            return null;
        }

        return $user->searchPreference()->with('neighborhood')->first();
    }
}
