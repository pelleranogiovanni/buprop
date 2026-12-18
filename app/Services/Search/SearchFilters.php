<?php

namespace App\Services\Search;

use App\Models\Neighborhood;
use App\Support\SearchCatalog;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Normaliza y valida los criterios de búsqueda, vengan de los filtros de la pantalla
 * (HU-007) o de la interpretación en lenguaje natural (HU-008). Todo lo que no
 * pasa la validación se descarta: nunca llega a la consulta a la base.
 */
class SearchFilters
{
    /** Claves de criterio, en el orden en que se muestran los chips. */
    public const KEYS = [
        'operation_type',
        'property_type',
        'neighborhood_id',
        'min_price',
        'max_price',
        'rooms',
        'bedrooms',
        'bathrooms',
        'min_m2',
        'available_from',
        'features',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        $criteria = [];

        $operation = self::string($input['operation_type'] ?? null);
        if ($operation !== null && array_key_exists($operation, SearchCatalog::OPERATIONS)) {
            $criteria['operation_type'] = $operation;
        }

        $type = self::string($input['property_type'] ?? null);
        if ($type !== null && array_key_exists($type, SearchCatalog::PROPERTY_TYPES)) {
            $criteria['property_type'] = $type;
        }

        $neighborhood = self::string($input['neighborhood_id'] ?? null);
        if ($neighborhood !== null && $neighborhood !== 'all'
            && Neighborhood::where('neighborhood_id', $neighborhood)->exists()) {
            $criteria['neighborhood_id'] = $neighborhood;
        }

        foreach (['min_price', 'max_price', 'min_m2'] as $key) {
            $value = self::number($input[$key] ?? null);
            if ($value !== null && $value > 0) {
                $criteria[$key] = $value;
            }
        }

        if (isset($criteria['min_price'], $criteria['max_price']) && $criteria['min_price'] > $criteria['max_price']) {
            [$criteria['min_price'], $criteria['max_price']] = [$criteria['max_price'], $criteria['min_price']];
        }

        foreach (['rooms', 'bedrooms', 'bathrooms'] as $key) {
            $value = self::number($input[$key] ?? null);
            if ($value !== null && $value >= 1 && $value <= 20) {
                $criteria[$key] = (int) $value;
            }
        }

        $date = self::date($input['available_from'] ?? null);
        if ($date !== null) {
            $criteria['available_from'] = $date;
        }

        $features = array_values(array_unique(array_filter(
            array_map(fn ($f) => is_string($f) ? trim($f) : null, (array) ($input['features'] ?? [])),
            fn ($f) => $f !== null && array_key_exists($f, SearchCatalog::FEATURES)
        )));
        if ($features !== []) {
            $criteria['features'] = $features;
        }

        return $criteria;
    }

    /**
     * Chips legibles de los criterios ("Criterios detectados", Fig. 14).
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array{key: string, value: string|null, label: string}>
     */
    public static function chips(array $criteria): array
    {
        $chips = [];

        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $criteria)) {
                continue;
            }
            $value = $criteria[$key];

            if ($key === 'features') {
                foreach ($value as $feature) {
                    $chips[] = ['key' => 'features', 'value' => $feature, 'label' => SearchCatalog::FEATURES[$feature]];
                }

                continue;
            }

            $label = match ($key) {
                'operation_type'  => SearchCatalog::OPERATIONS[$value],
                'property_type'   => SearchCatalog::PROPERTY_TYPES[$value],
                'neighborhood_id' => Neighborhood::where('neighborhood_id', $value)->value('name') ?? 'Zona',
                'min_price'       => 'Desde $'.self::money($value),
                'max_price'       => 'Hasta $'.self::money($value),
                'rooms'           => self::plural($value, 'ambiente', 'ambientes').' o más',
                'bedrooms'        => self::plural($value, 'dormitorio', 'dormitorios').' o más',
                'bathrooms'       => self::plural($value, 'baño', 'baños').' o más',
                'min_m2'          => 'Desde '.self::money($value).' m²',
                'available_from'  => 'Disponible al '.CarbonImmutable::parse($value)->format('d/m/Y'),
            };

            $chips[] = ['key' => $key, 'value' => null, 'label' => $label];
        }

        return $chips;
    }

    private static function string(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function number(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = str_replace([' ', '$'], '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private static function date(mixed $value): ?string
    {
        $value = self::string($value);
        if ($value === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private static function money(float|int $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    private static function plural(int $value, string $one, string $many): string
    {
        return $value.' '.($value === 1 ? $one : $many);
    }
}
