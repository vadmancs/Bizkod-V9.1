<?php

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;

class TourPolicy
{
    /** Drafts and tours of guides who are not verified are only visible to their guide and to admins. */
    public function view(?User $user, Tour $tour): bool
    {
        return $tour->isLive() || $user?->id === $tour->guide_id || (bool) $user?->isAdmin();
    }

    public function create(User $user): bool
    {
        // From the booked verification call onward a guide may prepare tours (they stay hidden until verified).
        return $user->isGuide() && $user->guideProfile()->exists() && (bool) $user->verification?->status->canPrepare();
    }

    public function update(User $user, Tour $tour): bool
    {
        return $user->id === $tour->guide_id;
    }

    public function book(User $user, Tour $tour): bool
    {
        return $user->isTourist() && $tour->isLive();
    }
}
