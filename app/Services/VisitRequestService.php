<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestAnswered;
use App\Notifications\VisitRequestReceived;
use App\Support\ListingTerms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Solicitudes de visita (HU-012) y su gestión por el publicador (Fig. 31).
 */
class VisitRequestService
{
    public const RELATIONS = ['listing.property.city', 'listing.property.neighborhood', 'listing.publisher', 'requester'];

    public function __construct(private readonly RequestPresenter $presenter) {}

    public function create(array $data, User $user): VisitRequest
    {
        $listing = Listing::query()
            ->where('listing_id', $data['listing_id'])
            ->where('moderation_status', Listing::STATUS_PUBLISHED)
            ->firstOrFail();

        // CA1: sólo una propiedad disponible.
        if ($listing->availability_status !== 'available') {
            $label = mb_strtolower(ListingTerms::AVAILABILITY_STATUSES[$listing->availability_status] ?? $listing->availability_status);
            throw ValidationException::withMessages([
                'preferred_date' => "Esta propiedad está {$label} y por ahora no recibe solicitudes de visita.",
            ]);
        }

        if ($listing->publisher_id === $user->id) {
            throw ValidationException::withMessages([
                'preferred_date' => 'No podés solicitar una visita a tu propia publicación.',
            ]);
        }

        // CA3: no se permite otra solicitud mientras haya una pendiente.
        $pending = VisitRequest::query()
            ->where('listing_id', $listing->listing_id)
            ->where('requester_id', $user->id)
            ->pending()
            ->exists();
        if ($pending) {
            throw ValidationException::withMessages([
                'preferred_date' => 'Ya tenés una solicitud de visita pendiente para esta propiedad. Podés seguirla desde tu panel.',
            ]);
        }

        $contactPhone = $data['contact_phone'] ?? $user->phone;

        // Actualizar el teléfono de la cuenta si el interesado lo solicitó.
        if (! empty($data['update_phone']) && ! empty($data['contact_phone'])) {
            $user->update(['phone' => $data['contact_phone']]);
        }

        // CA2: se registra con fecha y franja. No se confirma automáticamente.
        $visit = VisitRequest::create([
            'listing_id' => $listing->listing_id,
            'requester_id' => $user->id,
            'preferred_date' => $data['preferred_date'],
            'preferred_time_slot' => $data['preferred_time_slot'],
            'preferred_time' => $data['preferred_time'] ?? null,
            'alternative_date' => $data['alternative_date'] ?? null,
            'comment' => $data['comment'] ?? null,
            'contact_phone' => $contactPhone,
            'status' => VisitRequest::STATUS_REQUESTED,
        ]);

        // CA1 y CA2: la solicitud se envía al propietario o inmobiliaria.
        $listing->publisher?->notify(new VisitRequestReceived($visit->load(self::RELATIONS)));

        return $visit;
    }

    /**
     * Confirmar visita (Fig. 31): requested → scheduled. Avisa al interesado.
     */
    public function confirm(VisitRequest $visit): void
    {
        $this->ensureStatus($visit, [VisitRequest::STATUS_REQUESTED], 'Sólo se puede confirmar una solicitud pendiente.');

        $visit->update(['status' => VisitRequest::STATUS_SCHEDULED]);
        $visit->requester?->notify(new VisitRequestAnswered($visit->load(self::RELATIONS)));
    }

    /**
     * Rechazar o cancelar (Fig. 31): requested|scheduled → cancelled, con motivo opcional.
     */
    public function reject(VisitRequest $visit, ?string $reason): void
    {
        $this->ensureStatus(
            $visit,
            [VisitRequest::STATUS_REQUESTED, VisitRequest::STATUS_SCHEDULED],
            'Esta solicitud ya no se puede rechazar.'
        );

        $visit->update([
            'status' => VisitRequest::STATUS_CANCELLED,
            'comment' => ['text' => $visit->comment['text'], 'rejection_reason' => $reason],
        ]);
        $visit->requester?->notify(new VisitRequestAnswered($visit->load(self::RELATIONS)));
    }

    /**
     * Marcar como realizada: scheduled → done, haya pasado o no la fecha.
     */
    public function markDone(VisitRequest $visit): void
    {
        $this->ensureStatus($visit, [VisitRequest::STATUS_SCHEDULED], 'Sólo se puede marcar como realizada una visita confirmada.');

        $visit->update(['status' => VisitRequest::STATUS_DONE]);
    }

    public function belongsToPublisher(VisitRequest $visit, User $user): bool
    {
        return $visit->listing()->where('publisher_id', $user->id)->exists();
    }

    public function receivedQuery(User $publisher): Builder
    {
        return VisitRequest::with(self::RELATIONS)
            ->whereHas('listing', fn (Builder $query) => $query->where('publisher_id', $publisher->id))
            ->latest();
    }

    public function sentQuery(User $requester): Builder
    {
        return VisitRequest::with(self::RELATIONS)
            ->where('requester_id', $requester->id)
            ->latest();
    }

    public function paginate(Builder $query, ?string $status, int $perPage = 10): LengthAwarePaginator
    {
        return $query
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (VisitRequest $visit) => $this->presenter->visit($visit));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(Builder $query, int $limit = 3): array
    {
        return $query->limit($limit)->get()
            ->map(fn (VisitRequest $visit) => $this->presenter->visit($visit))
            ->all();
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function ensureStatus(VisitRequest $visit, array $allowed, string $message): void
    {
        if (! in_array($visit->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
