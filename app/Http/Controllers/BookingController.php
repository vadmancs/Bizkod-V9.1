<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The tourist's side of a booking: ask, pay, cancel. */
class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): View
    {
        return view('bookings.index', [
            'bookings' => $request->user()->bookings()
                ->with(['tour.city', 'tour.guide', 'payment'])
                ->latest()->get(),
        ]);
    }

    public function store(StoreBookingRequest $request, Tour $tour): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->bookings->request(
                tourist: $request->user(),
                tour: $tour,
                people: (int) $data['people'],
                slot: isset($data['tour_slot_id']) ? $tour->slots()->find($data['tour_slot_id']) : null,
                startsAt: isset($data['date'], $data['time']) ? Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time']) : null,
                note: $data['note'] ?? null,
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.index')->with('status', 'Request sent! The guide will answer soon.');
    }

    public function pay(Booking $booking): RedirectResponse
    {
        Gate::authorize('manageAsTourist', $booking);

        return $this->attempt(fn () => $this->bookings->pay($booking), 'Payment received (simulated). Your tour is confirmed!');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('manageAsTourist', $booking);

        return $this->attempt(fn () => $this->bookings->cancel($booking), 'Booking cancelled.');
    }

    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}
