<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactRequest extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /** Estados del DER (Tabla 38). */
    public const STATUS_SENT = 'sent';

    public const STATUS_READ = 'read';

    public const STATUS_CLOSED = 'closed';

    protected $table = 'contact_requests';
    protected $primaryKey = 'contact_id';

    protected $fillable = [
        'listing_id',
        'requester_id',
        'message',
        'contact_preference',
        'contact_phone',
        'status',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id', 'listing_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }
}