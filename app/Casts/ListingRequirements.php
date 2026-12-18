<?php

namespace App\Casts;

use App\Support\ListingTerms;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * `listings.requirements` (TEXT) guardado como JSON estructurado.
 * Los textos libres previos se leen como "otros requisitos".
 */
class ListingRequirements implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (blank($value)) {
            return ListingTerms::emptyRequirements();
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return ['documents' => [], 'other' => $value];
        }

        return [
            'documents' => array_values(array_intersect(
                array_keys(ListingTerms::REQUIRED_DOCUMENTS),
                (array) ($decoded['documents'] ?? [])
            )),
            'other' => $decoded['other'] ?? null,
        ];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if (is_string($value)) {
            return $value;
        }

        $value = array_merge(ListingTerms::emptyRequirements(), (array) $value);

        return json_encode([
            'documents' => array_values((array) $value['documents']),
            'other'     => filled($value['other']) ? $value['other'] : null,
        ], JSON_UNESCAPED_UNICODE);
    }
}
