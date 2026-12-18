<?php

namespace App\Support;

/**
 * Catálogos de requisitos, condiciones y disponibilidad de una publicación (HU-004 CA4-CA6).
 *
 * El DER del TFG guarda requisitos y condiciones en los campos TEXT `listings.requirements`
 * y `listings.conditions`; acá se define su estructura (JSON) y sus etiquetas visibles.
 */
class ListingTerms
{
    public const REQUIRED_DOCUMENTS = [
        'payslip'      => 'Recibo de sueldo',
        'guarantor'    => 'Garantía o garante',
        'advance'      => 'Mes de adelanto',
        'deposit'      => 'Depósito',
        'id_documents' => 'Documentación personal',
    ];

    public const PAYMENT_METHODS = [
        'transfer'   => 'Transferencia',
        'cash'       => 'Efectivo',
        'negotiable' => 'A convenir',
    ];

    public const SERVICES_INCLUDED = [
        'included'     => 'Incluidos',
        'not_included' => 'No incluidos',
        'partial'      => 'Parcialmente incluidos',
    ];

    public const ALLOWED_USES = [
        'residential' => 'Vivienda familiar',
        'commercial'  => 'Comercial',
        'negotiable'  => 'A convenir',
    ];

    public const AVAILABILITY_STATUSES = [
        'available'   => 'Disponible',
        'reserved'    => 'Reservada',
        'unavailable' => 'No disponible',
    ];

    /**
     * @return array{documents: array<int, string>, other: ?string}
     */
    public static function emptyRequirements(): array
    {
        return ['documents' => [], 'other' => null];
    }

    /**
     * @return array{payment_method: ?string, services_included: ?string, allowed_use: ?string, availability_notes: ?string, notes: ?string}
     */
    public static function emptyConditions(): array
    {
        return [
            'payment_method'     => null,
            'services_included'  => null,
            'allowed_use'        => null,
            'availability_notes' => null,
            'notes'              => null,
        ];
    }

    /**
     * Texto legible de los requisitos, separado por comas.
     */
    public static function requirementsText(array $requirements): string
    {
        return implode(', ', self::requirementsList($requirements));
    }

    /**
     * Requisitos legibles, uno por elemento.
     *
     * @return array<int, string>
     */
    public static function requirementsList(array $requirements): array
    {
        $labels = array_map(
            fn (string $key) => self::REQUIRED_DOCUMENTS[$key] ?? $key,
            $requirements['documents'] ?? []
        );

        if (filled($requirements['other'] ?? null)) {
            $labels[] = $requirements['other'];
        }

        return $labels;
    }

    /**
     * Texto legible de las condiciones particulares.
     */
    public static function conditionsText(array $conditions): string
    {
        $parts = array_filter([
            isset(self::PAYMENT_METHODS[$conditions['payment_method'] ?? ''])
                ? 'Forma de pago: '.self::PAYMENT_METHODS[$conditions['payment_method']] : null,
            isset(self::SERVICES_INCLUDED[$conditions['services_included'] ?? ''])
                ? 'Servicios: '.mb_strtolower(self::SERVICES_INCLUDED[$conditions['services_included']]) : null,
            isset(self::ALLOWED_USES[$conditions['allowed_use'] ?? ''])
                ? 'Uso permitido: '.mb_strtolower(self::ALLOWED_USES[$conditions['allowed_use']]) : null,
            $conditions['notes'] ?? null,
        ]);

        return implode('. ', $parts);
    }
}
