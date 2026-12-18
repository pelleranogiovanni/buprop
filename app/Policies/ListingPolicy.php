<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'agency']);
    }

    /**
     * El publicador edita sus propias publicaciones; al guardar vuelven a revisión (HU-004 CA8).
     */
    public function update(User $user, Listing $listing): bool
    {
        return $user->hasAnyRole(['owner', 'agency']) && (int) $listing->publisher_id === (int) $user->id;
    }
}
