<?php

namespace App\Services;

use App\Models\ContactRequest;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\ContactRequestReceived;
use App\Support\ListingTerms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Consultas del interesado al propietario o inmobiliaria (HU-011).
 */
class ContactRequestService
{
    public const RELATIONS = ['listing.property.city', 'listing.property.neighborhood', 'listing.publisher', 'requester'];

    public function __construct(private readonly RequestPresenter $presenter) {}

    public function create(array $data, User $user): ContactRequest
    {
        $listing = Listing::query()
            ->where('listing_id', $data['listing_id'])
            ->where('moderation_status', Listing::STATUS_PUBLISHED)
            ->firstOrFail();

        // CA3: si la propiedad no está disponible se informa el estado.
        if ($listing->availability_status !== 'available') {
            $label = mb_strtolower(ListingTerms::AVAILABILITY_STATUSES[$listing->availability_status] ?? $listing->availability_status);
            throw ValidationException::withMessages([
                'message' => "Esta propiedad está {$label} y por ahora no recibe consultas.",
            ]);
        }

        if (! $listing->allow_messages) {
            throw ValidationException::withMessages([
                'message' => 'Esta publicación no acepta consultas en este momento.',
            ]);
        }

        if ($listing->publisher_id === $user->id) {
            throw ValidationException::withMessages([
                'message' => 'No podés enviarte una consulta a tu propia publicación.',
            ]);
        }

        // Actualizar el teléfono de la cuenta si el interesado lo solicitó.
        if (! empty($data['update_phone']) && ! empty($data['contact_phone'])) {
            $user->update(['phone' => $data['contact_phone']]);
        }

        // CA2: queda asociada a la publicación (y por ella al publicador) y al interesado.
        $contact = ContactRequest::create([
            'listing_id' => $listing->listing_id,
            'requester_id' => $user->id,
            'message' => $data['message'],
            'contact_preference' => $data['contact_preference'],
            'contact_phone' => $data['contact_phone'] ?? null,
            'status' => ContactRequest::STATUS_SENT,
        ]);

        // CA1: el publicador recibe la consulta por correo.
        $listing->publisher?->notify(new ContactRequestReceived($contact->load(self::RELATIONS)));

        return $contact;
    }

    /**
     * "Marcar como revisada" (Fig. 30): sent → read.
     */
    public function markRead(ContactRequest $contact): void
    {
        if ($contact->status === ContactRequest::STATUS_SENT) {
            $contact->update(['status' => ContactRequest::STATUS_READ]);
        }
    }

    public function belongsToPublisher(ContactRequest $contact, User $user): bool
    {
        return $contact->listing()->where('publisher_id', $user->id)->exists();
    }

    /**
     * Consultas recibidas en las publicaciones del propietario o inmobiliaria.
     */
    public function receivedQuery(User $publisher): Builder
    {
        return ContactRequest::with(self::RELATIONS)
            ->whereHas('listing', fn (Builder $query) => $query->where('publisher_id', $publisher->id))
            ->latest();
    }

    /**
     * Consultas enviadas por el interesado.
     */
    public function sentQuery(User $requester): Builder
    {
        return ContactRequest::with(self::RELATIONS)
            ->where('requester_id', $requester->id)
            ->latest();
    }

    public function paginate(Builder $query, ?string $status, int $perPage = 10): LengthAwarePaginator
    {
        return $query
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (ContactRequest $contact) => $this->presenter->contact($contact));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(Builder $query, int $limit = 3): array
    {
        return $query->limit($limit)->get()
            ->map(fn (ContactRequest $contact) => $this->presenter->contact($contact))
            ->all();
    }
}
