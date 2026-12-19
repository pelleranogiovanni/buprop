<?php

namespace App\Models;

use App\Casts\VisitComment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VisitRequest extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /** Estados del DER (Tabla 39). */
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_DONE = 'done';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'visit_requests';
    protected $primaryKey = 'visit_id';

    protected $fillable = [
        'listing_id',
        'requester_id',
        'preferred_date',
        'preferred_time_slot',
        'preferred_time',
        'alternative_date',
        'comment',
        'contact_phone',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'alternative_date' => 'date',
            'comment' => VisitComment::class,
        ];
    }

    /**
     * Visita pendiente (HU-012 CA3): sin responder, o confirmada con fecha que
     * todavía no pasó. Una rechazada, realizada o confirmada vencida no bloquea.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('status', self::STATUS_REQUESTED)
            ->orWhere(fn (Builder $scheduled) => $scheduled
                ->where('status', self::STATUS_SCHEDULED)
                ->whereDate('preferred_date', '>=', now()->toDateString())));
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id', 'listing_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }
}