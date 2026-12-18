<?php

namespace App\Support;

/**
 * Catálogo compartido por la búsqueda por filtros (HU-007), la búsqueda en lenguaje
 * natural (HU-008) y las preferencias del interesado (HU-006).
 */
class SearchCatalog
{
    public const OPERATIONS = [
        'rent' => 'Alquiler',
        'sale' => 'Venta',
    ];

    /** Mismos tipos que acepta el formulario de publicación (HU-004). */
    public const PROPERTY_TYPES = [
        'house'      => 'Casa',
        'apartment'  => 'Departamento',
        'commercial' => 'Local comercial',
    ];

    /** Filtros avanzados de HU-007 CA5 (comodidades y condiciones de la publicación). */
    public const FEATURES = [
        'patio'            => 'Patio',
        'garage'           => 'Garaje / cochera',
        'pets'             => 'Apto mascotas',
        'family'           => 'Apto grupo familiar',
        'pool'             => 'Pileta / piscina',
        'air_conditioning' => 'Aire acondicionado',
        'furnished'        => 'Amueblado',
    ];

    /** Valor guardado en properties.amenities para las comodidades sin columna propia. */
    public const AMENITY_VALUES = [
        'pool'             => 'piscina',
        'air_conditioning' => 'aire_acondicionado',
        'furnished'        => 'amoblado',
    ];

    public const CURRENCIES = ['ARS', 'USD'];

    public const SORTS = [
        'relevance' => 'Más relevantes',
        'newest'    => 'Más recientes',
        'price_asc' => 'Menor precio',
    ];

    /** Ejemplos de uso para HU-008 CA4. */
    public const NATURAL_LANGUAGE_EXAMPLES = [
        'Alquiler de 2 dormitorios en el centro hasta $200000',
        'Casa en venta con patio y garaje',
        'Departamento en alquiler que acepte mascotas',
        'Casa con 3 ambientes en Barrio Norte',
    ];
}
