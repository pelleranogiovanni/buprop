<?php

namespace App\Models;

use App\Casts\ListingConditions;
use App\Casts\ListingRequirements;
use App\Support\ListingTerms;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /** Estados de moderación del DER del TFG (Tabla 36). */
    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_REJECTED = 'rejected';

    public const MODERATION_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_IN_REVIEW,
        self::STATUS_PUBLISHED,
        self::STATUS_REJECTED,
    ];

    protected $table = 'listings';
    protected $primaryKey = 'listing_id';

    protected $fillable = [
        'property_id',
        'publisher_id',
        'operation_type',
        'price',
        'currency',
        'availability_status',
        'moderation_status',
        'requirements',
        'conditions',
        'allows_pets',
        'allows_children',
        'available_from',
        'allow_messages',
        'published_at',
    ];

    protected $casts = [
        'available_from' => 'date',
        'published_at' => 'datetime',
        'rejected_at' => 'datetime',
        'allow_messages' => 'boolean',
        'allows_pets' => 'boolean',
        'allows_children' => 'boolean',
        'price' => 'decimal:2',
        'requirements' => ListingRequirements::class,
        'conditions' => ListingConditions::class,
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id', 'property_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    public function contactRequests(): HasMany
    {
        return $this->hasMany(ContactRequest::class, 'listing_id', 'listing_id');
    }

    public function visitRequests(): HasMany
    {
        return $this->hasMany(VisitRequest::class, 'listing_id', 'listing_id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(ModerationLog::class, 'listing_id', 'listing_id');
    }

    public function requirementsText(): string
    {
        return ListingTerms::requirementsText($this->requirements);
    }

    public function conditionsText(): string
    {
        return ListingTerms::conditionsText($this->conditions);
    }

    /**
     * Último rechazo o suspensión informado por un administrador (HU-004 CA8).
     */
    public function latestRejection(): ?ModerationLog
    {
        if ($this->moderation_status !== self::STATUS_REJECTED) {
            return null;
        }

        return $this->moderationLogs()
            ->whereIn('action', [ModerationLog::ACTION_REJECTED, ModerationLog::ACTION_SUSPENDED])
            ->latest()
            ->first();
    }

    /**
     * Motivo del último rechazo o suspensión (HU-004 CA8).
     */
    public function latestRejectionReason(): ?string
    {
        return $this->latestRejection()?->reason;
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('publisher_id', $user->id);
    }

    public function scopeAvailable($query)
    {
        return $query->where('availability_status', 'available')
                    ->where('moderation_status', self::STATUS_PUBLISHED);
    }

    /**
     * Filtros de búsqueda ya normalizados por App\Services\Search\SearchFilters (HU-007).
     * Cantidades y superficie son mínimos; la fecha pide que la propiedad esté
     * disponible a esa fecha (sin fecha cargada se considera disponible ya).
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeWithFilters(Builder $query, array $filters): Builder
    {
        $property = fn (callable $callback) => fn (Builder $q) => $q->whereHas('property', $callback);

        return $query
            ->when($filters['operation_type'] ?? null, fn (Builder $q, string $val) => $q->where('operation_type', $val))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $val) => $q->where('price', '>=', $val))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $val) => $q->where('price', '<=', $val))
            ->when($filters['available_from'] ?? null, fn (Builder $q, string $val) => $q->where(
                fn (Builder $w) => $w->whereNull('available_from')->orWhereDate('available_from', '<=', $val)
            ))
            ->when($filters['property_type'] ?? null, fn (Builder $q, string $val) => $property(fn (Builder $p) => $p->where('property_type', $val))($q))
            ->when($filters['neighborhood_id'] ?? null, fn (Builder $q, string $val) => $property(fn (Builder $p) => $p->where('neighborhood_id', $val))($q))
            ->when($filters['rooms'] ?? null, fn (Builder $q, $val) => $property(fn (Builder $p) => $p->where('rooms', '>=', $val))($q))
            ->when($filters['bedrooms'] ?? null, fn (Builder $q, $val) => $property(fn (Builder $p) => $p->where('bedrooms', '>=', $val))($q))
            ->when($filters['bathrooms'] ?? null, fn (Builder $q, $val) => $property(fn (Builder $p) => $p->where('bathrooms', '>=', $val))($q))
            ->when($filters['min_m2'] ?? null, fn (Builder $q, $val) => $property(
                fn (Builder $p) => $p->whereRaw('COALESCE(total_m2, covered_m2) >= CAST(? AS DECIMAL(10,2))', [$val])
            )($q))
            ->when($filters['q'] ?? null, fn (Builder $q, string $val) => $property(function (Builder $p) use ($val) {
                $like = '%'.mb_strtolower($val).'%';
                $p->where(fn (Builder $w) => $w
                    ->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$like]));
            })($q));
    }

    /**
     * Comodidades y condiciones (HU-007 CA5). Ver App\Support\SearchCatalog::FEATURES.
     *
     * @param  array<int, string>  $features
     */
    public function scopeWithFeatures(Builder $query, array $features): Builder
    {
        $features = array_filter($features);

        foreach ($features as $feature) {
            match ($feature) {
                'patio'  => $query->whereHas('property', fn (Builder $p) => $p->where('has_patio', true)),
                'garage' => $query->whereHas('property', fn (Builder $p) => $p->where('has_garage', true)),
                'pets'   => $query->where('allows_pets', true),
                'family' => $query->where('allows_children', true),
                'pool', 'air_conditioning', 'furnished' => $query->whereHas('property', fn (Builder $p) => $p->whereJsonContains(
                    'amenities',
                    \App\Support\SearchCatalog::AMENITY_VALUES[$feature]
                )),
                default => null,
            };
        }

        return $query;
    }

    public function scopeWithSort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            default     => $query->orderBy('created_at', 'desc'),
        };
    }
}