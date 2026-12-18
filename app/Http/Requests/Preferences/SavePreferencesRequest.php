<?php

namespace App\Http\Requests\Preferences;

use App\Support\SearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Preferencias de búsqueda del interesado (HU-006 CA1, Tabla 33 SearchPreference).
 * Todos los campos son opcionales (CA3).
 */
class SavePreferencesRequest extends FormRequest
{
    public const AMENITIES = ['patio', 'garage', 'pets', 'family', 'pool', 'air_conditioning', 'furnished'];

    public const CONDITIONS = ['income_proof', 'guarantor'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('tenant');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation_type'  => ['nullable', Rule::in(array_keys(SearchCatalog::OPERATIONS))],
            'property_type'   => ['nullable', Rule::in(array_keys(SearchCatalog::PROPERTY_TYPES))],
            'neighborhood_id' => ['nullable', 'uuid', 'exists:neighborhoods,neighborhood_id'],
            'min_price'       => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'max_price'       => ['nullable', 'numeric', 'min:0', 'max:999999999999', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'currency'        => ['nullable', Rule::in(SearchCatalog::CURRENCIES)],
            'rooms'           => ['nullable', 'integer', 'min:1', 'max:20'],
            'bedrooms'        => ['nullable', 'integer', 'min:1', 'max:20'],
            'bathrooms'       => ['nullable', 'integer', 'min:1', 'max:20'],
            'min_total_m2'    => ['nullable', 'numeric', 'min:1', 'max:99999'],
            'amenities'       => ['nullable', 'array'],
            'amenities.*'     => [Rule::in(self::AMENITIES)],
            'conditions'      => ['nullable', 'array'],
            'conditions.*'    => [Rule::in(self::CONDITIONS)],
            'desired_available_from' => ['nullable', 'date_format:Y-m-d'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_price.gte'      => 'El precio máximo no puede ser menor que el mínimo.',
            'min_price.numeric'  => 'Ingresá un precio válido.',
            'max_price.numeric'  => 'Ingresá un precio válido.',
            'min_total_m2.numeric' => 'Ingresá una superficie válida.',
            'min_total_m2.min'   => 'La superficie debe ser mayor a 0.',
            'desired_available_from.date_format' => 'Ingresá una fecha válida.',
            'notes.max'          => 'Los comentarios no pueden superar los 1000 caracteres.',
        ];
    }
}
