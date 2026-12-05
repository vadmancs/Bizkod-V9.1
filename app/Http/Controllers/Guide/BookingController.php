<?php

namespace App\Http\Controllers\Guide;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The guide's side of a booking: accept, decline, mark as completed. */
class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): View
    {
        return view('guide.bookings', [
            'bookings' => Booking::whereHas('tour', fn ($q) => $q->where('guide_id', $request->user()->id))
                ->with(['tour', 'tourist', 'payment'])
                ->latest()->get(),
        ]);
    }

    public function accept(Booking $booking): RedirectResponse
    {
        return $this->attempt($booking, fn () => $this->bookings->accept($booking), 'Booking accepted. The tourist can now pay.');
    }

    public function decline(Booking $booking): RedirectResponse
    {
        return $this->attempt($booking, fn () => $this->bookings->decline($booking), 'Booking declined.');
    }

    public function complete(Booking $booking): RedirectResponse
    {
        return $this->attempt($booking, fn () => $this->bookings->complete($booking), 'Tour completed. Your payout has been released.');
    }

    private function attempt(Booking $booking, callable $action, string $success): RedirectResponse
    {
        Gate::authorize('manageAsGuide', $booking);

        try {
            $action();
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}
