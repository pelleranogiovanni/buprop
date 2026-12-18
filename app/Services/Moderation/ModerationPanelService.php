<?php

namespace App\Services\Moderation;

use App\Models\Listing;
use App\Models\ModerationLog;
use App\Models\User;
use App\Services\ListingPublicationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Datos del panel de revisión (TFG Fig. 32) y del detalle de revisión (Fig. 33).
 */
class ModerationPanelService
{
    public const FILTERS = ['search', 'status', 'operation', 'publisher_type', 'date_from', 'date_to'];

    public function __construct(
        private readonly ListingPublicationService $publicationService
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function index(array $filters): array
    {
        return [
            'stats'    => $this->stats(),
            'listings' => $this->listings($filters),
            'filters'  => collect(self::FILTERS)->mapWithKeys(fn ($key) => [$key => (string) ($filters[$key] ?? '')])->all(),
        ];
    }

    /**
     * @return array{in_review: int, published: int, rejected: int, reviewed: int}
     */
    public function stats(): array
    {
        $counts = Listing::query()
            ->selectRaw('moderation_status, count(*) as aggregate')
            ->groupBy('moderation_status')
            ->pluck('aggregate', 'moderation_status');

        $published = (int) ($counts[Listing::STATUS_PUBLISHED] ?? 0);
        $rejected = (int) ($counts[Listing::STATUS_REJECTED] ?? 0);

        return [
            'in_review' => (int) ($counts[Listing::STATUS_IN_REVIEW] ?? 0),
            'published' => $published,
            'rejected'  => $rejected,
            'reviewed'  => $published + $rejected,
        ];
    }

    /**
     * Listado filtrable por usuario (búsqueda), operación, fecha, estado y tipo de publicador (HU-005 CA1 y CA4).
     *
     * @param  array<string, mixed>  $filters
     */
    public function listings(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? null;
        $operation = $filters['operation'] ?? null;
        $publisherType = $filters['publisher_type'] ?? null;

        return Listing::query()
            ->with(['property.neighborhood', 'property.city', 'publisher.roles'])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $term = '%'.mb_strtolower($search).'%';
                $query
                    ->whereHas('property', fn (Builder $property) => $property
                        ->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(address) LIKE ?', [$term])
                        ->orWhereHas('neighborhood', fn (Builder $n) => $n->whereRaw('LOWER(name) LIKE ?', [$term])))
                    ->orWhereHas('publisher', fn (Builder $publisher) => $publisher
                        ->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(business_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]));
            }))
            ->when(in_array($status, Listing::MODERATION_STATUSES, true), fn (Builder $query) => $query->where('moderation_status', $status))
            ->when(in_array($operation, ['rent', 'sale'], true), fn (Builder $query) => $query->where('operation_type', $operation))
            ->when(in_array($publisherType, ['owner', 'agency'], true), fn (Builder $query) => $query
                ->whereHas('publisher', fn (Builder $publisher) => $publisher->role($publisherType)))
            ->when($this->validDate($filters['date_from'] ?? null), fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($this->validDate($filters['date_to'] ?? null), fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            // Primero lo que espera revisión, después lo más reciente.
            ->orderByRaw('CASE WHEN moderation_status = ? THEN 0 ELSE 1 END', [Listing::STATUS_IN_REVIEW])
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Listing $listing) => [
                'listing_id'        => $listing->listing_id,
                'title'             => $listing->property->title,
                'location'          => $this->location($listing),
                'neighborhood'      => $listing->property->neighborhood?->name,
                'publisher'         => $this->publisher($listing->publisher),
                'operation_type'    => $listing->operation_type,
                'price'             => (float) $listing->price,
                'currency'          => $listing->currency,
                'moderation_status' => $listing->moderation_status,
                'created_at'        => $listing->created_at?->toDateString(),
            ]);
    }

    /**
     * Todo lo que cargó el publicador, más el estado de revisión y la última decisión.
     *
     * @return array<string, mixed>
     */
    public function detail(Listing $listing): array
    {
        $listing->loadMissing(['property.neighborhood', 'property.city', 'property.images', 'publisher.roles']);
        $data = $this->publicationService->formData($listing);
        $lastDecision = $listing->moderationLogs()->with('admin:id,name')->latest()->first();

        return [
            ...$data,
            'neighborhood'    => $listing->property->neighborhood?->name,
            'city'            => $listing->property->city?->name,
            'location'        => $this->location($listing),
            'publisher'       => $this->publisher($listing->publisher),
            'created_at'      => $listing->created_at?->toIso8601String(),
            'published_at'    => $listing->published_at?->toIso8601String(),
            'rejected_at'     => $listing->rejected_at?->toIso8601String(),
            'last_decision'   => $lastDecision ? [
                'action'     => $lastDecision->action,
                'reason'     => $lastDecision->reason,
                'admin_name' => $lastDecision->admin?->name,
                'created_at' => $lastDecision->created_at?->toIso8601String(),
            ] : null,
            'checklist'       => $this->checklist($listing, $data),
        ];
    }

    /**
     * Checklist de revisión calculado a partir de lo cargado (Fig. 33).
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{label: string, ok: bool}>
     */
    private function checklist(Listing $listing, array $data): array
    {
        $conditionsComplete = filled($data['payment_method']) && filled($data['services_included']) && filled($data['allowed_use']);

        return [
            ['label' => 'Datos generales completos', 'ok' => filled($data['title']) && filled($data['description']) && filled($data['property_type'])],
            ['label' => 'Precio informado', 'ok' => (float) $listing->price > 0],
            ['label' => 'Ubicación cargada', 'ok' => filled($data['neighborhood_id']) && filled($data['address'])],
            ['label' => 'Imágenes cargadas', 'ok' => count($data['images']) > 0],
            ['label' => 'Requisitos y condiciones informados', 'ok' => (count($data['required_documents']) > 0 || filled($data['requirements_other'])) && $conditionsComplete],
            ['label' => 'Disponibilidad cargada', 'ok' => filled($data['availability_status'])],
        ];
    }

    private function location(Listing $listing): string
    {
        return collect([$listing->property->neighborhood?->name, $listing->property->city?->name])->filter()->implode(', ');
    }

    /**
     * @return array{name: string, type: string, email: string}
     */
    private function publisher(User $user): array
    {
        $isAgency = $user->hasRole('agency');

        return [
            'name'  => $isAgency ? ($user->business_name ?: $user->name) : $user->name,
            'type'  => $isAgency ? 'agency' : 'owner',
            'email' => $user->email,
        ];
    }

    private function validDate(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
