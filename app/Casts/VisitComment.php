<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * `visit_requests.comment` (TEXT, Tabla 39 del DER). La tabla no tiene columna
 * para el motivo del rechazo que muestra el diseño (Fig. 31), así que se guarda
 * acá junto al comentario del interesado, como JSON:
 * {"text": "...", "rejection_reason": "..."}. Un texto libre previo se lee como
 * comentario.
 *
 * @implements CastsAttributes<array{text: ?string, rejection_reason: ?string}, mixed>
 */
class VisitComment implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (blank($value)) {
            return ['text' => null, 'rejection_reason' => null];
        }

        $decoded = json_decode((string) $value, true);

        if (! is_array($decoded) || ! array_key_exists('rejection_reason', $decoded)) {
            return ['text' => (string) $value, 'rejection_reason' => null];
        }

        return [
            'text' => filled($decoded['text'] ?? null) ? (string) $decoded['text'] : null,
            'rejection_reason' => filled($decoded['rejection_reason'] ?? null) ? (string) $decoded['rejection_reason'] : null,
        ];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || is_string($value)) {
            return filled($value) ? $value : null;
        }

        $text = filled($value['text'] ?? null) ? (string) $value['text'] : null;
        $reason = filled($value['rejection_reason'] ?? null) ? (string) $value['rejection_reason'] : null;

        if ($reason === null) {
            return $text;
        }

        return json_encode(['text' => $text, 'rejection_reason' => $reason], JSON_UNESCAPED_UNICODE);
    }
}
