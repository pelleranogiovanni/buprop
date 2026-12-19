<?php

namespace App\Support;

use App\Models\ContactRequest;
use App\Models\VisitRequest;

/**
 * Etiquetas de consultas y visitas (Tablas 38 y 39 del DER, Fig. 30 y 31).
 */
final class VisitTerms
{
    public const TIME_SLOTS = [
        'morning' => 'Mañana',
        'afternoon' => 'Tarde',
        'evening' => 'Noche',
    ];

    public const VISIT_STATUSES = [
        VisitRequest::STATUS_REQUESTED => 'Pendiente de confirmación',
        VisitRequest::STATUS_SCHEDULED => 'Confirmada',
        VisitRequest::STATUS_DONE => 'Realizada',
        VisitRequest::STATUS_CANCELLED => 'Cancelada',
    ];

    public const CONTACT_STATUSES = [
        ContactRequest::STATUS_SENT => 'Enviada',
        ContactRequest::STATUS_READ => 'Revisada',
        ContactRequest::STATUS_CLOSED => 'Cerrada',
    ];

    /** "05/07/2026, tarde (18:00)" */
    public static function when(VisitRequest $visit): string
    {
        $text = $visit->preferred_date?->format('d/m/Y') ?? 'sin fecha';
        $slot = self::TIME_SLOTS[$visit->preferred_time_slot] ?? $visit->preferred_time_slot;
        if ($slot) {
            $text .= ', '.mb_strtolower($slot);
        }
        if ($visit->preferred_time) {
            $text .= " ({$visit->preferred_time})";
        }

        return $text;
    }
}
