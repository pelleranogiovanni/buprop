<?php

namespace App\Services\Search;

use App\Models\Listing;
use App\Models\SearchPreference;
use App\Support\SearchCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Compatibilidad entre una publicación y las preferencias del interesado (HU-006).
 *
 * Sólo cuenta los datos que el interesado informó (CA3). Las preferencias nunca
 * filtran: ordenan o destacan resultados (HU-006 CA5, HU-007 CA6, HU-008 CA3).
 */
class PreferenceMatcher
{
    /** Desde este porcentaje la tarjeta se marca como compatible. */
    public const COMPATIBLE_THRESHOLD = 0.75;

    /**
     * Criterios informados en las preferencias: clave => [etiqueta, valor].
     *
     * @return array<string, array{label: string, value: mixed}>
     */
    public function criteria(SearchPreference $preference): array
    {
        $criteria = [];

        if ($preference->operation_type) {
            $criteria['operation_type'] = ['label' => SearchCatalog::OPERATIONS[$preference->operation_type] ?? $preference->operation_type, 'value' => $preference->operation_type];
        }
        if ($preference->property_type) {
            $criteria['property_type'] = ['label' => SearchCatalog::PROPERTY_TYPES[$preference->property_type] ?? $preference->property_type, 'value' => $preference->property_type];
        }
        if ($preference->neighborhood_id) {
            $criteria['neighborhood_id'] = ['label' => $preference->neighborhood?->name ?? 'Barrio', 'value' => $preference->neighborhood_id];
        }
        if ($preference->min_price !== null || $preference->max_price !== null) {
            $criteria['budget'] = ['label' => 'Presupuesto', 'value' => [
                'min' => $preference->min_price !== null ? (float) $preference->min_price : null,
                'max' => $preference->max_price !== null ? (float) $preference->max_price : null,
            ]];
        }
        foreach (['min_rooms' => 'Ambientes', 'min_bedrooms' => 'Dormitorios', 'min_bathrooms' => 'Baños'] as $field => $label) {
            if ($preference->{$field}) {
                $criteria[$field] = ['label' => $label, 'value' => (int) $preference->{$field}];
            }
        }
        if ($preference->min_total_m2) {
            $criteria['min_total_m2'] = ['label' => 'Superficie', 'value' => (float) $preference->min_total_m2];
        }
        if ($preference->needs_patio) {
            $criteria['needs_patio'] = ['label' => 'Patio', 'value' => true];
        }
        if ($preference->needs_garage) {
            $criteria['needs_garage'] = ['label' => 'Garaje', 'value' => true];
        }
        if ($preference->requires_pets_allowed) {
            $criteria['requires_pets_allowed'] = ['label' => 'Mascotas', 'value' => true];
        }
        if ($preference->requires_children_allowed) {
            $criteria['requires_children_allowed'] = ['label' => 'Grupo familiar', 'value' => true];
        }
        foreach ($preference->extraAmenities() as $extra) {
            $criteria['amenity:'.$extra] = ['label' => SearchCatalog::FEATURES[$extra], 'value' => SearchCatalog::AMENITY_VALUES[$extra]];
        }
        if ($preference->desired_available_from) {
            $criteria['desired_available_from'] = ['label' => 'Disponibilidad', 'value' => $preference->desired_available_from->format('Y-m-d')];
        }

        return $criteria;
    }

    /**
     * Detalle de coincidencia de una publicación (con property cargada).
     *
     * @return array{score: int, total: int, percent: int, compatible: bool, matched: array<int, string>}
     */
    public function match(Listing $listing, SearchPreference $preference): array
    {
        $criteria = $this->criteria($preference);
        $property = $listing->property;
        $matched = [];

        foreach ($criteria as $key => $criterion) {
            $value = $criterion['value'];
            $ok = str_starts_with($key, 'amenity:')
                ? in_array($value, (array) ($property->amenities ?? []), true)
                : match ($key) {
                'operation_type'  => $listing->operation_type === $value,
                'property_type'   => $property->property_type === $value,
                'neighborhood_id' => $property->neighborhood_id === $value,
                'budget'          => ($value['min'] === null || (float) $listing->price >= $value['min'])
                    && ($value['max'] === null || (float) $listing->price <= $value['max']),
                'min_rooms'       => (int) $property->rooms >= $value,
                'min_bedrooms'    => (int) $property->bedrooms >= $value,
                'min_bathrooms'   => (int) $property->bathrooms >= $value,
                'min_total_m2'    => (float) ($property->total_m2 ?? $property->covered_m2) >= $value,
                'needs_patio'     => (bool) $property->has_patio,
                'needs_garage'    => (bool) $property->has_garage,
                'requires_pets_allowed'     => (bool) $listing->allows_pets,
                'requires_children_allowed' => (bool) $listing->allows_children,
                'desired_available_from'    => $listing->available_from === null
                    || $listing->available_from->format('Y-m-d') <= $value,
                default => false,
            };

            if ($ok) {
                $matched[] = $criterion['label'];
            }
        }

        $total = count($criteria);
        $score = count($matched);

        return [
            'score'      => $score,
            'total'      => $total,
            'percent'    => $total > 0 ? (int) round($score * 100 / $total) : 0,
            'compatible' => $total > 0 && $score / $total >= self::COMPATIBLE_THRESHOLD,
            'matched'    => $matched,
        ];
    }

    /**
     * Ordena por cantidad de preferencias cumplidas (desempata por más recientes).
     * Requiere que la consulta tenga unida la tabla properties con el alias "sp".
     */
    public function orderByScore(Builder $query, SearchPreference $preference): Builder
    {
        $parts = [];
        $bindings = [];

        foreach ($this->criteria($preference) as $key => $criterion) {
            $value = $criterion['value'];

            if (str_starts_with($key, 'amenity:')) {
                $exists = DB::table('properties as pa')
                    ->whereColumn('pa.property_id', 'sp.property_id')
                    ->whereJsonContains('pa.amenities', $value);
                $parts[] = 'CASE WHEN EXISTS ('.$exists->toSql().') THEN 1 ELSE 0 END';
                array_push($bindings, ...$exists->getBindings());

                continue;
            }

            switch ($key) {
                case 'operation_type':
                    $parts[] = 'CASE WHEN listings.operation_type = ? THEN 1 ELSE 0 END';
                    $bindings[] = $value;
                    break;
                case 'property_type':
                    $parts[] = 'CASE WHEN sp.property_type = ? THEN 1 ELSE 0 END';
                    $bindings[] = $value;
                    break;
                case 'neighborhood_id':
                    $parts[] = 'CASE WHEN sp.neighborhood_id = ? THEN 1 ELSE 0 END';
                    $bindings[] = $value;
                    break;
                case 'budget':
                    $conditions = [];
                    if ($value['min'] !== null) {
                        $conditions[] = 'listings.price >= ?';
                        $bindings[] = $value['min'];
                    }
                    if ($value['max'] !== null) {
                        $conditions[] = 'listings.price <= ?';
                        $bindings[] = $value['max'];
                    }
                    $parts[] = 'CASE WHEN '.implode(' AND ', $conditions).' THEN 1 ELSE 0 END';
                    break;
                case 'min_rooms':
                case 'min_bedrooms':
                case 'min_bathrooms':
                    $column = 'sp.'.substr($key, 4);
                    $parts[] = "CASE WHEN {$column} >= ? THEN 1 ELSE 0 END";
                    $bindings[] = $value;
                    break;
                case 'min_total_m2':
                    $parts[] = 'CASE WHEN COALESCE(sp.total_m2, sp.covered_m2) >= CAST(? AS DECIMAL(10,2)) THEN 1 ELSE 0 END';
                    $bindings[] = $value;
                    break;
                case 'needs_patio':
                    $parts[] = 'CASE WHEN sp.has_patio THEN 1 ELSE 0 END';
                    break;
                case 'needs_garage':
                    $parts[] = 'CASE WHEN sp.has_garage THEN 1 ELSE 0 END';
                    break;
                case 'requires_pets_allowed':
                    $parts[] = 'CASE WHEN listings.allows_pets THEN 1 ELSE 0 END';
                    break;
                case 'requires_children_allowed':
                    $parts[] = 'CASE WHEN listings.allows_children THEN 1 ELSE 0 END';
                    break;
                case 'desired_available_from':
                    $parts[] = 'CASE WHEN listings.available_from IS NULL OR listings.available_from <= ? THEN 1 ELSE 0 END';
                    $bindings[] = $value.' 23:59:59';
                    break;
            }
        }

        if ($parts !== []) {
            $query->orderByRaw('('.implode(' + ', $parts).') DESC', $bindings);
        }

        return $query->orderByDesc('listings.created_at');
    }
}
