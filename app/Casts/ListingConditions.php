<?php

namespace App\Casts;

use App\Support\ListingTerms;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * `listings.conditions` (TEXT) guardado como JSON estructurado: forma de pago,
 * servicios, uso permitido y observación de disponibilidad. Los textos libres
 * previos se leen como notas.
 */
class ListingConditions implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (blank($value)) {
            return ListingTerms::emptyConditions();
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return array_merge(ListingTerms::emptyConditions(), ['notes' => $value]);
        }

        return array_merge(
            ListingTerms::emptyConditions(),
            array_intersect_key($decoded, ListingTerms::emptyConditions())
        );
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || is_string($value)) {
            return $value;
        }

        $conditions = array_map(
            fn ($item) => filled($item) ? $item : null,
            array_merge(ListingTerms::emptyConditions(), array_intersect_key((array) $value, ListingTerms::emptyConditions()))
        );

        return json_encode($conditions, JSON_UNESCAPED_UNICODE);
    }
}
