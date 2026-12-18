<?php

namespace App\Casts;

use App\Support\SearchCatalog;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * `search_preferences.notes` (TEXT, "observaciones adicionales sobre la búsqueda"
 * en la Tabla 33 del DER). Las comodidades que la tabla no tiene como columna
 * (pileta, aire acondicionado, amueblado) se guardan acá junto al comentario,
 * como JSON: {"text": "...", "extras": ["pool", ...]}. Un texto libre previo
 * se lee como comentario.
 *
 * @implements CastsAttributes<array{text: ?string, extras: array<int, string>}, mixed>
 */
class PreferenceNotes implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (blank($value)) {
            return ['text' => null, 'extras' => []];
        }

        $decoded = json_decode((string) $value, true);

        if (! is_array($decoded) || ! array_key_exists('extras', $decoded)) {
            return ['text' => (string) $value, 'extras' => []];
        }

        return [
            'text'   => filled($decoded['text'] ?? null) ? (string) $decoded['text'] : null,
            'extras' => self::validExtras((array) $decoded['extras']),
        ];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || is_string($value)) {
            return filled($value) ? $value : null;
        }

        $text = filled($value['text'] ?? null) ? (string) $value['text'] : null;
        $extras = self::validExtras((array) ($value['extras'] ?? []));

        if ($extras === []) {
            return $text;
        }

        return json_encode(['text' => $text, 'extras' => $extras], JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<int, mixed>  $extras
     * @return array<int, string>
     */
    private static function validExtras(array $extras): array
    {
        return array_values(array_intersect(array_keys(SearchCatalog::AMENITY_VALUES), $extras));
    }
}
