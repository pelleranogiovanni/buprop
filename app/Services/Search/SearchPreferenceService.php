<?php

namespace App\Services\Search;

use App\Models\City;
use App\Models\SearchPreference;
use App\Models\User;
use App\Support\SearchCatalog;
use Illuminate\Support\Str;

/**
 * Alta y edición de las preferencias del interesado (HU-006 CA1, CA3 y CA6).
 */
class SearchPreferenceService
{
    private const DEFAULT_CITY = 'Villa Ángela';

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(User $user, array $data): SearchPreference
    {
        $amenities = (array) ($data['amenities'] ?? []);
        $conditions = (array) ($data['conditions'] ?? []);
        $blank = fn (string $key) => ($data[$key] ?? null) === null || $data[$key] === '' ? null : $data[$key];

        return SearchPreference::updateOrCreate(
            ['user_id' => $user->id],
            [
                'city_id'                   => City::where('name', self::DEFAULT_CITY)->value('city_id'),
                'operation_type'            => $blank('operation_type'),
                'property_type'             => $blank('property_type'),
                'neighborhood_id'           => $blank('neighborhood_id'),
                'min_price'                 => $blank('min_price'),
                'max_price'                 => $blank('max_price'),
                'currency'                  => $blank('currency') ?? 'ARS',
                'min_rooms'                 => $blank('rooms'),
                'min_bedrooms'              => $blank('bedrooms'),
                'min_bathrooms'             => $blank('bathrooms'),
                'min_total_m2'              => $blank('min_total_m2'),
                'needs_patio'               => in_array('patio', $amenities, true),
                'needs_garage'              => in_array('garage', $amenities, true),
                'requires_pets_allowed'     => in_array('pets', $amenities, true),
                'requires_children_allowed' => in_array('family', $amenities, true),
                'desired_available_from'    => $blank('desired_available_from'),
                'has_income_proof'          => in_array('income_proof', $conditions, true),
                'has_guarantor'             => in_array('guarantor', $conditions, true),
                'notes'                     => [
                    'text'   => $blank('notes'),
                    'extras' => array_values(array_intersect(array_keys(SearchCatalog::AMENITY_VALUES), $amenities)),
                ],
            ]
        );
    }

    /**
     * Valores para precargar el formulario (CA6).
     *
     * @return array<string, mixed>
     */
    public function formData(?SearchPreference $preference): array
    {
        if (! $preference) {
            return [
                'operation_type' => '', 'property_type' => '', 'neighborhood_id' => '',
                'min_price' => '', 'max_price' => '', 'currency' => 'ARS',
                'rooms' => '', 'bedrooms' => '', 'bathrooms' => '', 'min_total_m2' => '',
                'amenities' => [], 'conditions' => [], 'desired_available_from' => '', 'notes' => '',
            ];
        }

        $number = fn ($value) => $value === null ? '' : (string) (float) $value;

        return [
            'operation_type'  => $preference->operation_type ?? '',
            'property_type'   => $preference->property_type ?? '',
            'neighborhood_id' => $preference->neighborhood_id ?? '',
            'min_price'       => $number($preference->min_price),
            'max_price'       => $number($preference->max_price),
            'currency'        => $preference->currency ?: 'ARS',
            'rooms'           => $preference->min_rooms ? (string) $preference->min_rooms : '',
            'bedrooms'        => $preference->min_bedrooms ? (string) $preference->min_bedrooms : '',
            'bathrooms'       => $preference->min_bathrooms ? (string) $preference->min_bathrooms : '',
            'min_total_m2'    => $number($preference->min_total_m2),
            'amenities'       => array_merge(array_keys(array_filter([
                'patio'  => $preference->needs_patio,
                'garage' => $preference->needs_garage,
                'pets'   => $preference->requires_pets_allowed,
                'family' => $preference->requires_children_allowed,
            ])), $preference->extraAmenities()),
            'conditions'      => array_keys(array_filter([
                'income_proof' => $preference->has_income_proof,
                'guarantor'    => $preference->has_guarantor,
            ])),
            'desired_available_from' => $preference->desired_available_from?->format('Y-m-d') ?? '',
            'notes'           => $preference->notes['text'] ?? '',
        ];
    }

    /**
     * Resumen en chips para el panel del interesado (Fig. 21) y el comparador.
     *
     * @return array<int, string>
     */
    public function chips(SearchPreference $preference): array
    {
        $currency = $preference->currency === 'USD' ? 'USD ' : 'AR$ ';
        $money = fn ($v) => $currency.number_format((float) $v, 0, ',', '.');
        $chips = [];

        if ($preference->operation_type) {
            $chips[] = SearchCatalog::OPERATIONS[$preference->operation_type] ?? $preference->operation_type;
        }
        if ($preference->property_type) {
            $chips[] = SearchCatalog::PROPERTY_TYPES[$preference->property_type] ?? $preference->property_type;
        }
        $chips[] = self::DEFAULT_CITY.($preference->neighborhood ? ' – '.$preference->neighborhood->name : '');
        if ($preference->min_price && $preference->max_price) {
            $chips[] = $money($preference->min_price).' a '.$money($preference->max_price);
        } elseif ($preference->max_price) {
            $chips[] = 'Hasta '.$money($preference->max_price);
        } elseif ($preference->min_price) {
            $chips[] = 'Desde '.$money($preference->min_price);
        }
        if ($preference->min_rooms) {
            $chips[] = "{$preference->min_rooms} o más amb.";
        }
        if ($preference->min_bedrooms) {
            $chips[] = "{$preference->min_bedrooms} o más dorm.";
        }
        if ($preference->min_bathrooms) {
            $chips[] = "{$preference->min_bathrooms} o más baños";
        }
        if ($preference->min_total_m2) {
            $chips[] = 'Desde '.number_format((float) $preference->min_total_m2, 0, ',', '.').' m²';
        }
        $extras = array_keys(array_filter([
            'patio'          => $preference->needs_patio,
            'garaje'         => $preference->needs_garage,
            'mascotas'       => $preference->requires_pets_allowed,
            'grupo familiar' => $preference->requires_children_allowed,
        ]));
        foreach ($preference->extraAmenities() as $extra) {
            $extras[] = Str::lower(SearchCatalog::FEATURES[$extra]);
        }
        if ($extras !== []) {
            $chips[] = implode(', ', $extras);
        }
        if ($preference->desired_available_from) {
            $chips[] = 'Disponible desde '.$preference->desired_available_from->format('d/m/Y');
        }

        return $chips;
    }
}
