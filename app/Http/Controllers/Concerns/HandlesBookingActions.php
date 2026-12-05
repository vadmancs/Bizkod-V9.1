<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\BookingException;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

trait HandlesBookingActions
{
    /** Run a booking action; a broken booking rule becomes a friendly error message. */
    protected function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }

    /**
     * The GPS point sent with a button press (may be missing: sharing is optional).
     * In demo mode a simulated position can be chosen instead, because the
     * presenting laptop is not standing at the meeting point.
     *
     * @return array{0: ?float, 1: ?float, 2: bool} latitude, longitude, simulated?
     */
    protected function location(Request $request, Booking $booking): array
    {
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'demo_location' => ['nullable', Rule::in(['meeting', 'far', 'none'])],
        ]);

        if (config('booking.demo_mode') && ! app()->isProduction() && isset($data['demo_location'])) {
            return match ($data['demo_location']) {
                'meeting' => [$booking->meeting_lat + 0.0003, $booking->meeting_lng, true],  // about 30 m away
                'far' => [$booking->meeting_lat + 0.02, $booking->meeting_lng, true],        // about 2 km away
                'none' => [null, null, true],
            };
        }

        $hasPoint = isset($data['lat'], $data['lng']);

        return [$hasPoint ? (float) $data['lat'] : null, $hasPoint ? (float) $data['lng'] : null, false];
    }
}
