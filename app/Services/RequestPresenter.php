<?php

namespace App\Services;

use App\Models\ContactRequest;
use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use App\Support\VisitTerms;

/**
 * Datos de consultas y visitas para los modales de detalle (Fig. 30 y 31), los
 * listados "Ver todas" y los paneles del publicador y del interesado.
 */
class RequestPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function contact(ContactRequest $contact): array
    {
        return [
            'contact_id' => $contact->contact_id,
            'status' => $contact->status,
            'status_label' => VisitTerms::CONTACT_STATUSES[$contact->status] ?? $contact->status,
            'message' => $contact->message,
            'contact_preference' => $contact->contact_preference,
            'contact_phone' => $contact->contact_phone,
            'created_at' => $contact->created_at?->toIso8601String(),
            'requester' => $this->person($contact->requester),
            'publisher_name' => $this->publisherName($contact->listing?->publisher),
            'listing' => $this->listing($contact->listing),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function visit(VisitRequest $visit): array
    {
        $comment = $visit->comment;

        return [
            'visit_id' => $visit->visit_id,
            'status' => $visit->status,
            'status_label' => VisitTerms::VISIT_STATUSES[$visit->status] ?? $visit->status,
            'preferred_date' => $visit->preferred_date?->toDateString(),
            'preferred_time_slot' => $visit->preferred_time_slot,
            'preferred_time' => $visit->preferred_time,
            'alternative_date' => $visit->alternative_date?->toDateString(),
            'comment' => $comment['text'],
            'rejection_reason' => $comment['rejection_reason'],
            'contact_phone' => $visit->contact_phone,
            'created_at' => $visit->created_at?->toIso8601String(),
            'requester' => $this->person($visit->requester),
            'publisher_name' => $this->publisherName($visit->listing?->publisher),
            'listing' => $this->listing($visit->listing),
            'can_confirm' => $visit->status === VisitRequest::STATUS_REQUESTED,
            'can_reject' => in_array($visit->status, [VisitRequest::STATUS_REQUESTED, VisitRequest::STATUS_SCHEDULED], true),
            'can_mark_done' => $visit->status === VisitRequest::STATUS_SCHEDULED,
        ];
    }

    /**
     * @return array{name: ?string, email: ?string, phone: ?string}
     */
    private function person(?User $user): array
    {
        return ['name' => $user?->name, 'email' => $user?->email, 'phone' => $user?->phone];
    }

    private function publisherName(?User $publisher): ?string
    {
        if (! $publisher) {
            return null;
        }

        return $publisher->hasRole('agency')
            ? ($publisher->business_name ?: $publisher->name)
            : 'Propietario particular';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function listing(?Listing $listing): ?array
    {
        if (! $listing) {
            return null;
        }

        $property = $listing->property;

        return [
            'listing_id' => $listing->listing_id,
            'title' => $property?->title,
            'location' => collect([$property?->neighborhood?->name, $property?->city?->name])->filter()->implode(', ') ?: null,
            'operation_type' => $listing->operation_type,
            'price' => (float) $listing->price,
            'currency' => $listing->currency,
            'moderation_status' => $listing->moderation_status,
        ];
    }
}
