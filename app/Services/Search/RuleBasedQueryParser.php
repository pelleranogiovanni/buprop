<?php

namespace App\Services\Search;

use App\Models\Neighborhood;
use Illuminate\Support\Str;

/**
 * Reglas de interpretación de consultas en lenguaje natural (HU-008, tarea 27 del
 * sprint backlog). Se usa cuando Ollama no está configurado o falla, y devuelve
 * los mismos criterios que la interpretación con IA, antes de validarlos.
 */
class RuleBasedQueryParser
{
    private const NUMBER_WORDS = [
        'un' => 1, 'una' => 1, 'uno' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4,
        'cinco' => 5, 'seis' => 6, 'siete' => 7, 'ocho' => 8, 'nueve' => 9, 'diez' => 10,
    ];

    /**
     * @return array<string, mixed>
     */
    public function parse(string $query): array
    {
        $text = $this->normalize($query);
        $criteria = [];

        if (preg_match('/\b(alquil\w*|renta\w*)\b/u', $text)) {
            $criteria['operation_type'] = 'rent';
        } elseif (preg_match('/\b(venta|vend\w*|compr\w*)\b/u', $text)) {
            $criteria['operation_type'] = 'sale';
        }

        if (preg_match('/\b(departamento|depto|dpto|monoambiente)s?\b/u', $text)) {
            $criteria['property_type'] = 'apartment';
        } elseif (preg_match('/\b(casa|vivienda|chalet)s?\b/u', $text)) {
            $criteria['property_type'] = 'house';
        } elseif (preg_match('/\b(local|oficina|comercial|negocio)(es|s)?\b/u', $text)) {
            $criteria['property_type'] = 'commercial';
        }

        $count = '(\d+|'.implode('|', array_keys(self::NUMBER_WORDS)).')';
        if (preg_match("/\\b{$count}\\s*(dormitorio|dorm|habitacion|cuarto|pieza)s?\\b/u", $text, $m)) {
            $criteria['bedrooms'] = $this->toInt($m[1]);
        }
        if (preg_match("/\\b{$count}\\s*(ambiente|amb)s?\\b/u", $text, $m)) {
            $criteria['rooms'] = $this->toInt($m[1]);
        }
        if (preg_match("/\\b{$count}\\s*banos?\\b/u", $text, $m)) {
            $criteria['bathrooms'] = $this->toInt($m[1]);
        }
        if (preg_match('/\b(\d+)\s*(m2|mts2?|metros( cuadrados)?)\b/u', $text, $m)) {
            $criteria['min_m2'] = (int) $m[1];
        }

        // El importe puede venir con la moneda adelante: "$300.000", "AR$ 300.000", "ARS 300000".
        $amount = '(?:ar\$|ars|\$)?\s*([\d.,]+)\s*(mil|k|millon(es)?|m)?\b';
        if (preg_match("/\\b(hasta|maximo|menos de|no mas de|tope( de)?)\\s*(de\\s*)?{$amount}/u", $text, $m)) {
            $criteria['max_price'] = $this->toAmount($m[4], $m[5] ?? '');
        }
        if (preg_match("/\\b(desde|minimo|mas de)\\s*(de\\s*)?{$amount}/u", $text, $m)) {
            $criteria['min_price'] = $this->toAmount($m[3], $m[4] ?? '');
        }

        $features = [];
        $patterns = [
            'patio'            => '/\bpatio\b/u',
            'garage'           => '/\b(garage|garaje|cochera)\b/u',
            'pets'             => '/\b(mascota|perro|gato|pet)s?\b/u',
            'family'           => '/\b(nino|nina|hijo|hija|familia|familiar)s?\b/u',
            'pool'             => '/\b(pileta|piscina)s?\b/u',
            'air_conditioning' => '/\baire acondicionado\b/u',
            'furnished'        => '/\b(amueblad|amoblad)\w*\b/u',
        ];
        foreach ($patterns as $feature => $pattern) {
            if (preg_match($pattern, $text)) {
                $features[] = $feature;
            }
        }
        if ($features !== []) {
            $criteria['features'] = $features;
        }

        if ($neighborhood = $this->findNeighborhood($text)) {
            $criteria['neighborhood_id'] = $neighborhood;
        }

        return $criteria;
    }

    private function normalize(string $query): string
    {
        $text = Str::lower(Str::ascii($query));

        return preg_replace('/\s+/', ' ', $text);
    }

    private function toInt(string $value): int
    {
        return is_numeric($value) ? (int) $value : (self::NUMBER_WORDS[$value] ?? 0);
    }

    private function toAmount(string $number, string $unit): float
    {
        // "200.000" o "200,000" son miles; "1,5" con unidad es decimal.
        if ($unit !== '' && preg_match('/^\d+[.,]\d{1,2}$/', $number)) {
            $value = (float) str_replace(',', '.', $number);
        } else {
            $value = (float) str_replace(['.', ','], '', $number);
        }

        return match (true) {
            in_array($unit, ['mil', 'k'], true) => $value * 1000,
            str_starts_with($unit, 'millon'), $unit === 'm' => $value * 1000000,
            default => $value,
        };
    }

    private function findNeighborhood(string $text): ?string
    {
        $candidates = Neighborhood::query()->get(['neighborhood_id', 'name'])
            ->map(fn (Neighborhood $n) => [
                'id'   => $n->neighborhood_id,
                'name' => $this->normalize($n->name),
                'short' => trim(preg_replace('/^(barrio|villa)\s+/', '', $this->normalize($n->name))),
            ])
            // Primero los nombres más largos ("barrio norte" antes que "norte").
            ->sortByDesc(fn (array $n) => strlen($n['name']));

        foreach ($candidates as $candidate) {
            if (preg_match('/\b'.preg_quote($candidate['name'], '/').'\b/u', $text)) {
                return $candidate['id'];
            }
        }

        foreach ($candidates as $candidate) {
            if ($candidate['short'] !== '' && $candidate['short'] !== $candidate['name']
                && preg_match('/\b(barrio|zona|en el|en)\s+'.preg_quote($candidate['short'], '/').'\b/u', $text)) {
                return $candidate['id'];
            }
        }

        return null;
    }
}
