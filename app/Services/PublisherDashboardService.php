<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Panel de publicaciones de propietarios e inmobiliarias (TFG Fig. 26).
 */
class PublisherDashboardService
{
    public function __construct(
        private readonly ContactRequestService $contacts,
        private readonly VisitRequestService $visits,
    ) {}

    public const STATUSES = [Listing::STATUS_IN_REVIEW, Listing::STATUS_PUBLISHED, Listing::STATUS_REJECTED];

    /**
     * @param  array{search?: ?string, status?: ?string, operation?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function build(User $user, array $filters): array
    {
        $isAgency = $user->hasRole('agency');

        return [
            'publisher'      => [
                'type'  => $isAgency ? 'agency' : 'owner',
                'label' => $isAgency ? ($user->business_name ?: $user->name) : 'Propietario',
            ],
            'stats'          => $this->stats($user),
            'listings'       => $this->listings($user, $filters),
            'filters'        => [
                'search'    => $filters['search'] ?? '',
                'status'    => $filters['status'] ?? '',
                'operation' => $filters['operation'] ?? '',
            ],
            'recentContacts' => $this->contacts->recent($this->contacts->receivedQuery($user)),
            'recentVisits'   => $this->visits->recent($this->visits->receivedQuery($user)),
        ];
    }

    /**
     * @return array{total: int, in_review: int, published: int, rejected: int}
     */
    public function stats(User $user): array
    {
        $counts = Listing::ownedBy($user)
            ->selectRaw('moderation_status, count(*) as aggregate')
            ->groupBy('moderation_status')
            ->pluck('aggregate', 'moderation_status');

        return [
            'total'    => (int) $counts->sum(),
            'in_review' => (int) ($counts[Listing::STATUS_IN_REVIEW] ?? 0),
            'published' => (int) ($counts[Listing::STATUS_PUBLISHED] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
        ];
    }

    /**
     * @param  array{search?: ?string, status?: ?string, operation?: ?string}  $filters
     */
    public function listings(User $user, array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Listing::ownedBy($user)
            ->with(['property.neighborhood', 'property.city'])
            ->withCount(['contactRequests', 'visitRequests'])
            ->when($search !== '', fn ($query) => $query->whereHas('property', function ($property) use ($search) {
                $term = '%'.mb_strtolower($search).'%';
                $property->where(fn ($q) => $q
                    ->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$term]));
            }))
            ->when(in_array($filters['status'] ?? null, self::STATUSES, true), fn ($query) => $query->where('moderation_status', $filters['status']))
            ->when(in_array($filters['operation'] ?? null, ['rent', 'sale'], true), fn ($query) => $query->where('operation_type', $filters['operation']))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Listing $listing) => [
                'listing_id'        => $listing->listing_id,
                'title'             => $listing->property->title,
                'operation_type'    => $listing->operation_type,
                'price'             => (float) $listing->price,
                'currency'          => $listing->currency,
                'location'          => $listing->property->neighborhood?->name ?? $listing->property->city?->name,
                'moderation_status' => $listing->moderation_status,
                'created_at'        => $listing->created_at?->toDateString(),
                'contacts_count'    => $listing->contact_requests_count,
                'visits_count'      => $listing->visit_requests_count,
            ]);
    }
}
