<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /** Only the tourist who made the booking may pay or cancel it. */
    public function manageAsTourist(User $user, Booking $booking): bool
    {
        return $user->id === $booking->tourist_id;
    }

    /** Only the guide who leads the tour may accept, decline or complete it. */
    public function manageAsGuide(User $user, Booking $booking): bool
    {
        return $user->id === $booking->tour->guide_id;
    }
}
