<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\SearchPreference;
use App\Support\ListingTerms;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PropertyComparisonService
{
    /** Máximo de propiedades en una misma comparación (HU-010 CA1 y CA4). */
    public const MAX_PROPERTIES = 3;

    public const LIMIT_MESSAGE = 'Alcanzaste el límite máximo: podés comparar hasta 3 propiedades a la vez.';

    private const OPERATION_LABELS = ['rent' => 'Alquiler', 'sale' => 'Venta'];

    private const PROPERTY_TYPE_LABELS = [
        'house' => 'Casa',
        'apartment' => 'Departamento',
        'commercial' => 'Local comercial',
    ];

    private const DISCLAIMER = 'Esta recomendación es orientativa y se basa en los datos disponibles de las publicaciones y tus preferencias registradas. La decisión final es tuya.';

    /**
     * Normaliza los ids pedidos (array o lista separada por comas), sin repetidos.
     *
     * @return array<int, string>
     */
    public function normalizeIds(mixed $ids): array
    {
        $ids = is_array($ids) ? $ids : explode(',', (string) $ids);

        return array_values(array_unique(array_filter(
            array_map(fn ($id) => trim((string) $id), $ids),
            fn (string $id) => Str::isUuid($id),
        )));
    }

    /**
     * Datos objetivos de cada propiedad para la comparación (HU-010 CA2), en el
     * orden pedido. Sólo publicaciones aprobadas; la disponibilidad se muestra.
     * Con preferencias, cada una lleva además su ajuste general (Fig. 17).
     *
     * @param  array<int, string>  $ids
     * @return array<int, array<string, mixed>>
     */
    public function compare(array $ids, ?SearchPreference $preference = null): array
    {
        $ids = array_slice($ids, 0, self::MAX_PROPERTIES);

        if ($ids === []) {
            return [];
        }

        return Listing::with(['property.city', 'property.neighborhood', 'property.coverImage', 'publisher.roles'])
            ->where('moderation_status', Listing::STATUS_PUBLISHED)
            ->whereIn('listing_id', $ids)
            ->get()
            ->sortBy(fn (Listing $listing) => array_search($listing->listing_id, $ids, true))
            ->map(fn (Listing $listing) => [
                ...$this->present($listing),
                'alignment' => $preference ? $this->alignment($listing, $preference) : null,
            ])
            ->values()
            ->all();
    }

    /**
     * Etiqueta de la tarjeta según los criterios cargados que cumple la propiedad:
     * todos = "high", al menos dos tercios = "observations", menos = "partial".
     */
    private function alignment(Listing $listing, SearchPreference $preference): ?string
    {
        $matches = $this->buildFit(collect([$listing]), $preference)[0]['match_count'];
        $total = count(array_filter([
            $preference->operation_type,
            $preference->property_type,
            $preference->max_price,
            $preference->min_bedrooms,
            $preference->needs_patio,
            $preference->needs_garage,
            $preference->requires_pets_allowed,
        ]));

        return match (true) {
            $matches === 0 => null,
            $matches === $total => 'high',
            $matches * 3 >= $total * 2 => 'observations',
            default => 'partial',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Listing $listing): array
    {
        $property = $listing->property;
        $publisher = $listing->publisher;

        return [
            'listing_id'          => $listing->listing_id,
            'title'               => $property->title,
            'operation_type'      => $listing->operation_type,
            'price'               => $listing->price,
            'currency'            => $listing->currency,
            'property_type'       => $property->property_type,
            'address'             => $property->address,
            'city_name'           => $property->city->name,
            'neighborhood_name'   => $property->neighborhood?->name,
            'rooms'               => $property->rooms,
            'bedrooms'            => $property->bedrooms,
            'bathrooms'           => $property->bathrooms,
            'covered_m2'          => $property->covered_m2,
            'total_m2'            => $property->total_m2,
            'has_patio'           => (bool) $property->has_patio,
            'has_garage'          => (bool) $property->has_garage,
            'allows_pets'         => (bool) $listing->allows_pets,
            'allows_children'     => (bool) $listing->allows_children,
            'requirements'        => $listing->requirementsText(),
            'conditions'          => $listing->conditionsText(),
            'availability_status' => $listing->availability_status,
            'availability_label'  => ListingTerms::AVAILABILITY_STATUSES[$listing->availability_status] ?? $listing->availability_status,
            'publisher_name'      => $publisher->hasRole('agency') && $publisher->business_name
                ? $publisher->business_name
                : $publisher->name,
            'available_from_label' => $this->availableFromLabel($listing),
            'cover_image'         => $property->coverImage?->url,
        ];
    }

    /** "Inmediata" sólo si está disponible y sin fecha futura; reservada o no disponible, la fecha cargada o "—". */
    private function availableFromLabel(Listing $listing): string
    {
        $date = $listing->available_from;

        if ($listing->availability_status === 'available' && ($date === null || $date->lte(today()))) {
            return 'Inmediata';
        }

        return $date?->isFuture() ? $date->format('d/m/Y') : '—';
    }

    /**
     * Chips de preferencias para el resumen del comparador.
     */
    public function summarizePreferences(SearchPreference $preference): array
    {
        $chips = [];

        if ($preference->operation_type) {
            $chips[] = self::OPERATION_LABELS[$preference->operation_type] ?? $preference->operation_type;
        }
        if ($preference->property_type) {
            $chips[] = self::PROPERTY_TYPE_LABELS[$preference->property_type] ?? $preference->property_type;
        }

        $location = $preference->city?->name;
        if ($preference->neighborhood?->name) {
            $location = trim(($location ? "{$location} – " : '') . $preference->neighborhood->name);
        }
        if ($location) {
            $chips[] = $location;
        }

        if ($preference->max_price) {
            $chips[] = 'Hasta AR$ ' . number_format((float) $preference->max_price, 0, ',', '.');
        }
        if ($preference->min_bedrooms) {
            $chips[] = "{$preference->min_bedrooms} o más dormitorios";
        }
        if ($preference->needs_patio) {
            $chips[] = 'Patio';
        }
        if ($preference->needs_garage) {
            $chips[] = 'Garaje/cochera';
        }
        if ($preference->requires_pets_allowed) {
            $chips[] = 'Acepta mascotas';
        }

        return ['chips' => $chips];
    }

    /**
     * Ajuste estructurado determinístico de cada propiedad contra las preferencias.
     */
    public function buildFit(Collection $listings, SearchPreference $preference): array
    {
        return $listings->map(function (Listing $listing) use ($preference) {
            $property = $listing->property;

            $cells = [
                'operation_type' => $preference->operation_type
                    ? $listing->operation_type === $preference->operation_type
                    : true,
                'property_type' => $preference->property_type
                    ? $property->property_type === $preference->property_type
                    : true,
                'budget' => $preference->max_price
                    ? (float) $listing->price <= (float) $preference->max_price
                    : true,
                'bedrooms' => $preference->min_bedrooms
                    ? (int) $property->bedrooms >= (int) $preference->min_bedrooms
                    : true,
                'patio' => (bool) $property->has_patio,
                'garage' => (bool) $property->has_garage,
                'pets' => (bool) $listing->allows_pets,
            ];

            return [
                'listing_id'  => $listing->listing_id,
                'title'       => $property->title,
                'price'       => (float) $listing->price,
                'cells'       => $cells,
                'match_count' => $this->countMatches($cells, $preference),
            ];
        })->values()->all();
    }

    /**
     * Análisis por reglas (fallback cuando la IA no está disponible o falla).
     */
    public function fallbackAnalysis(Collection $listings, SearchPreference $preference, array $fit): array
    {
        $recommended = $this->pickRecommended($fit, $preference);

        $highlights = collect($fit)->map(function (array $row) use ($preference, $recommended) {
            $overBudget = $preference->max_price && ! $row['cells']['budget'];
            $isRecommended = $row['listing_id'] === $recommended['listing_id'];

            return [
                'listing_id' => $row['listing_id'],
                'title'      => $row['title'],
                'text'       => $this->describe($row),
                'tone'       => $isRecommended ? 'positive' : ($overBudget ? 'warning' : 'neutral'),
            ];
        })->values()->all();

        return [
            'summary' => "La propiedad que mejor se ajusta a tus preferencias es \"{$recommended['title']}\", "
                . 'según la coincidencia con el tipo de operación, tipo de propiedad, presupuesto, dormitorios y comodidades registradas.',
            'highlights' => $highlights,
            'recommended_listing_id' => $recommended['listing_id'],
            'recommendation' => "Según tus preferencias cargadas, \"{$recommended['title']}\" aparece como la alternativa más alineada para revisar primero.",
            'disclaimer' => self::DISCLAIMER,
            'source' => 'fallback',
        ];
    }

    public function disclaimer(): string
    {
        return self::DISCLAIMER;
    }

    /**
     * Valida y normaliza la respuesta de la IA contra el set comparado.
     * Devuelve null si la respuesta es inválida (para usar fallback).
     */
    public function normalizeAiAnalysis(?array $ai, array $fit): ?array
    {
        if (! $ai) {
            return null;
        }

        $validIds = collect($fit)->pluck('listing_id')->all();
        $byId = collect($fit)->keyBy('listing_id');

        $titles = collect($fit)->pluck('title', 'listing_id')->all();
        $summary = $this->withTitles(trim((string) ($ai['summary'] ?? '')), $titles);
        $recommendation = $this->withTitles(trim((string) ($ai['recommendation'] ?? '')), $titles);
        $recommendedId = (string) ($ai['recommended_property_id'] ?? $ai['recommended_listing_id'] ?? '');

        if ($summary === '' || $recommendation === '' || ! in_array($recommendedId, $validIds, true)) {
            return null;
        }

        $highlights = collect($ai['highlights'] ?? [])
            ->map(function ($hl) use ($validIds, $byId) {
                $id = (string) ($hl['property_id'] ?? $hl['listing_id'] ?? '');
                $text = $this->withTitles(trim((string) ($hl['text'] ?? '')), $byId->pluck('title', 'listing_id')->all());
                if ($text === '' || ! in_array($id, $validIds, true)) {
                    return null;
                }

                return [
                    'listing_id' => $id,
                    'title'      => $byId[$id]['title'],
                    'text'       => $text,
                    'tone'       => $this->toneFor($byId[$id]['match_count']),
                ];
            })
            ->filter()
            ->values()
            ->all();

        if (empty($highlights)) {
            return null;
        }

        return [
            'summary' => $summary,
            'highlights' => $highlights,
            'recommended_listing_id' => $recommendedId,
            'recommendation' => $recommendation,
            'disclaimer' => self::DISCLAIMER,
            'source' => 'ai',
        ];
    }

    /**
     * El usuario nunca ve ids: si la IA nombra una propiedad por su id
     * ("la propiedad con el ID 6121…"), se reemplaza por su título.
     *
     * @param  array<string, string>  $titles  listing_id => título
     */
    private function withTitles(string $text, array $titles): string
    {
        $uuid = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

        return trim((string) preg_replace_callback(
            '/(?:\\b(?:con\\s+)?(?:el\\s+)?(?:id|listing_id)\\s*[:#]?\\s*)?["\'«]?('.$uuid.')["\'»]?/iu',
            function (array $m) use ($titles): string {
                $title = $titles[strtolower($m[1])] ?? null;

                return $title !== null ? "\"{$title}\"" : 'esta propiedad';
            },
            $text
        ));
    }

        private function countMatches(array $cells, SearchPreference $preference): int
    {
        $count = 0;
        if ($preference->operation_type && $cells['operation_type']) $count++;
        if ($preference->property_type && $cells['property_type']) $count++;
        if ($preference->max_price && $cells['budget']) $count++;
        if ($preference->min_bedrooms && $cells['bedrooms']) $count++;
        if ($preference->needs_patio && $cells['patio']) $count++;
        if ($preference->needs_garage && $cells['garage']) $count++;
        if ($preference->requires_pets_allowed && $cells['pets']) $count++;

        return $count;
    }

    private function pickRecommended(array $fit, SearchPreference $preference): array
    {
        $rows = collect($fit);
        $maxMatches = $rows->max('match_count');
        $top = $rows->where('match_count', $maxMatches);

        if ($top->count() === 1) {
            return $top->first();
        }

        // Empate: priorizar dentro del presupuesto y menor precio, luego tipo de propiedad.
        $withinBudget = $top->filter(fn ($r) => $r['cells']['budget']);
        $pool = $withinBudget->isNotEmpty() ? $withinBudget : $top;

        return $pool->sortBy('price')->first();
    }

    private function toneFor(int $matchCount): string
    {
        if ($matchCount >= 5) return 'positive';
        if ($matchCount >= 3) return 'neutral';

        return 'warning';
    }

    private function describe(array $row): string
    {
        $cells = $row['cells'];
        $pros = [];
        $cons = [];

        if ($cells['budget']) $pros[] = 'presupuesto'; else $cons[] = 'supera el presupuesto';
        if ($cells['property_type']) $pros[] = 'tipo de propiedad';
        if ($cells['bedrooms']) $pros[] = 'dormitorios';
        if ($cells['patio']) $pros[] = 'patio';
        if ($cells['garage']) $pros[] = 'garaje';
        if (! $cells['patio'] && ! $cells['garage']) $cons[] = 'sin patio ni garaje';

        $text = "{$row['title']}: ";
        $text .= $pros ? 'coincide con ' . implode(', ', $pros) : 'coincidencias limitadas con tus preferencias';
        if ($cons) {
            $text .= '; ' . implode(', ', $cons);
        }

        return $text . '.';
    }
}
