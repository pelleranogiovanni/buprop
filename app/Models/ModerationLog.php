<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModerationLog extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /** Acciones registradas (Tabla 37 del TFG). */
    public const ACTION_APPROVED = 'approved';

    public const ACTION_REJECTED = 'rejected';

    /** Baja de una publicación ya publicada (TFG, Roles y permisos: "aprobar, rechazar, suspender"). */
    public const ACTION_SUSPENDED = 'suspended';

    protected $table = 'moderation_logs';
    protected $primaryKey = 'moderation_id';

    protected $fillable = [
        'listing_id',
        'admin_id',
        'action',
        'reason',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id', 'listing_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}