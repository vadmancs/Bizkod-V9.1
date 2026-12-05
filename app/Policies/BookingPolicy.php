<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /** The tourist, the guide of the tour, and admins may see a booking. Nobody else. */
    public function view(User $user, Booking $booking): bool
    {
        return $this->actAsTourist($user, $booking) || $this->actAsGuide($user, $booking) || $user->isAdmin();
    }

    /** Only the tourist who made the booking. */
    public function actAsTourist(User $user, Booking $booking): bool
    {
        return $user->id === $booking->tourist_id;
    }

    /** Only the guide who leads the tour. */
    public function actAsGuide(User $user, Booking $booking): bool
    {
        return $user->id === $booking->tour->guide_id;
    }

    /** Either of the two people on the tour (not admins). */
    public function participate(User $user, Booking $booking): bool
    {
        return $this->actAsTourist($user, $booking) || $this->actAsGuide($user, $booking);
    }
}
