<?php

namespace App\Http\Requests\Concerns;

use App\Support\ListingTerms;
use Illuminate\Validation\Rule;

/**
 * Reglas compartidas por alta y edición de publicaciones (HU-004).
 */
trait ListingFormRules
{
    public const AMENITIES = ['patio', 'garage', 'piscina', 'aire_acondicionado', 'amoblado'];

    public const MAX_IMAGES = 5;

    public const MAX_IMAGE_KB = 5120;

    protected function listingRules(): array
    {
        return [
            // Datos generales
            'title'                   => ['required', 'string', 'max:200'],
            'description'             => ['required', 'string', 'max:5000'],
            'property_type'           => ['required', 'in:house,apartment,commercial'],

            // Operación y precio
            'operation_type'          => ['required', 'in:rent,sale'],
            'price'                   => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'currency'                => ['required', 'in:ARS,USD'],

            // Ubicación (CA7)
            'neighborhood_id'         => ['required', 'exists:neighborhoods,neighborhood_id'],
            'address'                 => ['required', 'string', 'max:140'],
            'map_url'                 => ['nullable', 'url', 'max:300'],
            'latitude'                => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'               => ['nullable', 'numeric', 'between:-180,180'],

            // Características
            'rooms'                   => ['required', 'integer', 'min:1', 'max:50'],
            'bedrooms'                => ['required', 'integer', 'min:0', 'max:50'],
            'bathrooms'               => ['required', 'integer', 'min:1', 'max:20'],
            'total_m2'                => ['required', 'numeric', 'min:1', 'max:999999'],
            'covered_m2'              => ['required', 'numeric', 'min:1', 'max:999999', 'lte:total_m2'],
            'amenities'               => ['array'],
            'amenities.*'             => [Rule::in(self::AMENITIES)],

            // Requisitos (CA4)
            'required_documents'      => ['array'],
            'required_documents.*'    => [Rule::in(array_keys(ListingTerms::REQUIRED_DOCUMENTS))],
            'requirements_other'      => ['nullable', 'string', 'max:1000'],

            // Condiciones (CA5)
            'allows_pets'             => ['required', 'boolean'],
            'allows_children'         => ['required', 'boolean'],
            'payment_method'          => ['required', Rule::in(array_keys(ListingTerms::PAYMENT_METHODS))],
            'services_included'       => ['required', Rule::in(array_keys(ListingTerms::SERVICES_INCLUDED))],
            'allowed_use'             => ['required', Rule::in(array_keys(ListingTerms::ALLOWED_USES))],

            // Disponibilidad (CA6)
            'availability_status'     => ['required', Rule::in(array_keys(ListingTerms::AVAILABILITY_STATUSES))],
            'available_from'          => ['nullable', 'date'],
            'availability_notes'      => ['nullable', 'string', 'max:500'],

            // Imágenes (CA3)
            'images.*'                => ['image', 'mimes:jpeg,png,jpg', 'max:'.self::MAX_IMAGE_KB],
        ];
    }

    protected function listingMessages(): array
    {
        return [
            'title.required'               => 'El título de la publicación es obligatorio.',
            'title.max'                    => 'El título no puede superar los 200 caracteres.',
            'description.required'         => 'La descripción es obligatoria.',
            'property_type.required'       => 'Elegí el tipo de propiedad.',
            'operation_type.required'      => 'Elegí el tipo de operación.',
            'price.required'               => 'Ingresá el precio.',
            'price.min'                    => 'El precio debe ser mayor a cero.',
            'neighborhood_id.required'     => 'Elegí el barrio o zona.',
            'address.required'             => 'Ingresá la dirección o una referencia.',
            'map_url.url'                  => 'El enlace de Google Maps no es válido.',
            'latitude.between'             => 'La latitud debe estar entre -90 y 90.',
            'longitude.between'            => 'La longitud debe estar entre -180 y 180.',
            'rooms.required'               => 'Indicá la cantidad de ambientes.',
            'bedrooms.required'            => 'Indicá la cantidad de dormitorios.',
            'bathrooms.required'           => 'Indicá la cantidad de baños.',
            'total_m2.required'            => 'Indicá los metros cuadrados totales.',
            'covered_m2.required'          => 'Indicá los metros cuadrados cubiertos.',
            'covered_m2.lte'               => 'Los m² cubiertos no pueden superar los m² totales.',
            'allows_pets.required'         => 'Indicá si acepta mascotas.',
            'allows_children.required'     => 'Indicá si acepta niños o grupo familiar.',
            'payment_method.required'      => 'Elegí la forma de pago.',
            'services_included.required'   => 'Indicá si los servicios están incluidos.',
            'allowed_use.required'         => 'Elegí el uso permitido.',
            'availability_status.required' => 'Elegí el estado de disponibilidad.',
            'images.required'              => 'Subí al menos una imagen de la propiedad.',
            'images.max'                   => 'Podés subir hasta '.self::MAX_IMAGES.' imágenes.',
            'images.*.image'               => 'Cada archivo debe ser una imagen.',
            'images.*.mimes'               => 'Las imágenes deben ser JPG o PNG.',
            'images.*.max'                 => 'Cada imagen puede pesar hasta 5 MB.',
        ];
    }

    protected function authorizedPublisher(): bool
    {
        return $this->user()?->hasAnyRole(['owner', 'agency']) ?? false;
    }
}
