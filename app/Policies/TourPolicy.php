<?php

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;

class TourPolicy
{
    /** Drafts are only visible to their guide. */
    public function view(?User $user, Tour $tour): bool
    {
        return $tour->isPublished() || $user?->id === $tour->guide_id;
    }

    public function create(User $user): bool
    {
        return $user->isGuide() && $user->guideProfile()->exists();
    }

    public function update(User $user, Tour $tour): bool
    {
        return $user->id === $tour->guide_id;
    }

    public function book(User $user, Tour $tour): bool
    {
        return $user->isTourist() && $tour->isPublished();
    }
}
