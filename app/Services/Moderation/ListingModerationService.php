<?php

namespace App\Services\Moderation;

use App\Models\Listing;
use App\Models\ModerationLog;
use App\Models\User;
use App\Notifications\ListingApproved;
use App\Notifications\ListingRejected;
use App\Notifications\ListingSuspended;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aprobación y rechazo de publicaciones por un administrador (HU-005 CA2 y CA3).
 * Cada decisión queda en moderation_logs (Tabla 37) y se notifica al publicador.
 */
class ListingModerationService
{
    public function approve(Listing $listing, User $admin): Listing
    {
        $this->ensureInReview($listing);

        $listing = DB::transaction(function () use ($listing, $admin) {
            $listing->moderation_status = Listing::STATUS_PUBLISHED;
            $listing->published_at = now();
            $listing->rejected_at = null;
            $listing->save();

            $this->log($listing, $admin, ModerationLog::ACTION_APPROVED);

            return $listing;
        });

        $listing->publisher->notify(new ListingApproved($listing));

        return $listing;
    }

    public function reject(Listing $listing, User $admin, string $reason): Listing
    {
        $this->ensureInReview($listing);

        $listing = DB::transaction(function () use ($listing, $admin, $reason) {
            $listing->moderation_status = Listing::STATUS_REJECTED;
            $listing->rejected_at = now();
            $listing->published_at = null;
            $listing->save();

            $this->log($listing, $admin, ModerationLog::ACTION_REJECTED, $reason);

            return $listing;
        });

        $listing->publisher->notify(new ListingRejected($listing, $reason));

        return $listing;
    }

    /**
     * Suspende una publicación ya publicada: deja de ser pública y vuelve al publicador
     * como rechazada con el motivo, para que la corrija y la reenvíe a revisión.
     * El DER no tiene un estado "suspendida": se usa rejected y la acción queda en el log.
     */
    public function suspend(Listing $listing, User $admin, string $reason): Listing
    {
        if ($listing->moderation_status !== Listing::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'moderation' => 'Sólo se pueden suspender publicaciones publicadas.',
            ]);
        }

        $listing = DB::transaction(function () use ($listing, $admin, $reason) {
            $listing->moderation_status = Listing::STATUS_REJECTED;
            $listing->rejected_at = now();
            $listing->published_at = null;
            $listing->save();

            $this->log($listing, $admin, ModerationLog::ACTION_SUSPENDED, $reason);

            return $listing;
        });

        $listing->publisher->notify(new ListingSuspended($listing, $reason));

        return $listing;
    }

    private function ensureInReview(Listing $listing): void
    {
        if ($listing->moderation_status !== Listing::STATUS_IN_REVIEW) {
            throw ValidationException::withMessages([
                'moderation' => 'Sólo se pueden moderar publicaciones en revisión.',
            ]);
        }
    }

    private function log(Listing $listing, User $admin, string $action, ?string $reason = null): void
    {
        ModerationLog::create([
            'listing_id' => $listing->listing_id,
            'admin_id'   => $admin->id,
            'action'     => $action,
            'reason'     => $reason,
        ]);
    }
}
