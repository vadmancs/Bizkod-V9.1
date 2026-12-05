<?php

namespace App\Policies;

use App\Models\GuideVerification;
use App\Models\User;

class GuideVerificationPolicy
{
    /**
     * Admins review every application. An agency reviews only the guides of
     * its own city – and nothing before the guide has named a city.
     */
    public function review(User $user, GuideVerification $verification): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $cityId = $user->isAgency() ? $user->agency?->city_id : null;

        return $cityId !== null && $verification->city_id === $cityId;
    }
}
