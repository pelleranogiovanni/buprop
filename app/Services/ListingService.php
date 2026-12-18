<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\SearchPreference;
use App\Services\Search\PreferenceMatcher;
use Illuminate\Pagination\LengthAwarePaginator;

class ListingService
{
    private const CARD_RELATIONS = [
        'property.city',
        'property.neighborhood',
        'property.coverImage',
        'publisher:id,name,business_name',
    ];

    public function __construct(
        private readonly PreferenceMatcher $matcher,
    ) {}

    public function getFeatured(int $limit = 3): array
    {
        return Listing::with([
            'property.city',
            'property.neighborhood',
            'property.coverImage',
            'publisher:id,name',
        ])
            ->available()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(fn (Listing $listing) => $this->formatListing($listing))
            ->values()
            ->toArray();
    }

    /**
     * Búsqueda de publicaciones visibles y disponibles (HU-007 CA7).
     *
     * Los criterios (ya normalizados) filtran; las preferencias del interesado sólo
     * ordenan y marcan la compatibilidad de cada tarjeta (HU-006 CA5, HU-007 CA6).
     *
     * @param  array<string, mixed>  $criteria
     */
    public function search(array $criteria, ?SearchPreference $preference = null, ?string $sort = null): LengthAwarePaginator
    {
        $query = Listing::query()
            ->select('listings.*')
            ->join('properties as sp', 'sp.property_id', '=', 'listings.property_id')
            ->with(self::CARD_RELATIONS)
            ->available()
            ->withFilters($criteria)
            ->withFeatures($criteria['features'] ?? []);

        match (true) {
            $sort === 'price_asc' => $query->orderBy('listings.price')->orderByDesc('listings.created_at'),
            $sort === 'relevance' && $preference !== null => $this->matcher->orderByScore($query, $preference),
            default => $query->orderByDesc('listings.created_at'),
        };

        return $query
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Listing $listing) => $this->formatListing($listing, $preference));
    }

    /**
     * Propiedades recomendadas según las preferencias (HU-006 CA4): sólo las que
     * cumplen al menos un criterio, de mayor a menor compatibilidad.
     */
    public function getRecommended(SearchPreference $preference, int $limit = 3): array
    {
        $query = Listing::query()
            ->select('listings.*')
            ->join('properties as sp', 'sp.property_id', '=', 'listings.property_id')
            ->with(self::CARD_RELATIONS)
            ->available();

        return $this->matcher->orderByScore($query, $preference)
            ->limit(30)
            ->get()
            ->map(fn (Listing $listing) => $this->formatListing($listing, $preference))
            ->filter(fn (array $card) => ($card['match']['score'] ?? 0) > 0)
            ->take($limit)
            ->values()
            ->toArray();
    }

    public function getSimilar(Listing $listing, int $limit = 3): array
    {
        $neighborhoodId = $listing->property->neighborhood_id;
        $propertyType = $listing->property->property_type;

        return Listing::with([
            'property.city',
            'property.neighborhood',
            'property.coverImage',
            'publisher:id,name',
        ])
            ->available()
            ->where('listing_id', '!=', $listing->listing_id)
            ->where('operation_type', $listing->operation_type)
            ->whereHas('property', function ($query) use ($neighborhoodId, $propertyType) {
                $query->where('neighborhood_id', $neighborhoodId)
                    ->orWhere('property_type', $propertyType);
            })
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(fn (Listing $similar) => $this->formatListing($similar))
            ->values()
            ->toArray();
    }

    private function formatListing(Listing $listing, ?SearchPreference $preference = null): array
    {
        return [
            'listing_id'        => $listing->listing_id,
            'operation_type'    => $listing->operation_type,
            'price'             => $listing->price,
            'currency'          => $listing->currency,
            'property_type'     => $listing->property->property_type,
            'title'             => $listing->property->title,
            'address'           => $listing->property->address,
            'rooms'             => $listing->property->rooms,
            'bedrooms'          => $listing->property->bedrooms,
            'bathrooms'         => $listing->property->bathrooms,
            'covered_m2'        => $listing->property->covered_m2,
            'total_m2'          => $listing->property->total_m2,
            'has_patio'         => (bool) $listing->property->has_patio,
            'has_garage'        => (bool) $listing->property->has_garage,
            'amenities'         => $listing->property->amenities,
            'city_name'         => $listing->property->city->name,
            'neighborhood_name' => $listing->property->neighborhood?->name,
            'publisher_name'    => $listing->publisher->name,
            'cover_image'       => $listing->property->coverImage?->url,
            'match'             => $preference ? $this->matcher->match($listing, $preference) : null,
        ];
    }
}
