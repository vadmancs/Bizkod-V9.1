<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintReason;
use App\Exceptions\BookingException;
use App\Http\Controllers\Concerns\HandlesBookingActions;
use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\Booking\BookingService;
use App\Services\Booking\Deadlines;
use App\Services\Booking\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The tourist's bookings: price summary, book and pay, list, detail, cancel. */
class BookingController extends Controller
{
    use HandlesBookingActions;

    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request, Deadlines $deadlines): View
    {
        $deadlines->process();

        return view('bookings.index', [
            'bookings' => $request->user()->bookings()->with(['tour.city', 'tour.guide', 'tour.stops', 'payment', 'review'])->latest('starts_at')->get(),
        ]);
    }

    /** Step 1: show the full price before anything is reserved. */
    public function checkout(BookingRequest $request, Tour $tour): View|RedirectResponse
    {
        $slot = $request->slot();
        $startsAt = $slot?->starts_at ?? $request->startsAt();

        if ($startsAt === null) {
            return back()->withInput()->withErrors(['booking' => 'Please choose a date and time.']);
        }

        return view('bookings.checkout', [
            'tour' => $tour->load(['city.region', 'guide']),
            'input' => $request->validated(),
            'startsAt' => $startsAt,
            'party' => $request->party(),
            'quote' => $this->bookings->quote($tour, $request->party()),
            'meeting' => $tour->meetingPoint(),
        ]);
    }

    /** Step 2: reserve the price on the card. The booking exists only if that worked. */
    public function store(BookingRequest $request, Tour $tour): RedirectResponse
    {
        try {
            $booking = $this->bookings->book(
                tourist: $request->user(),
                tour: $tour,
                party: $request->party(),
                slot: $request->slot(),
                startsAt: $request->startsAt(),
                note: $request->validated('note'),
            );
        } catch (BookingException $e) {
            return redirect()->route('tours.show', $tour)->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)->with('status', 'Booked! The price is reserved on your card and charged only after the tour. Your guide has been told.');
    }

    public function show(Booking $booking, Deadlines $deadlines): View
    {
        Gate::authorize('actAsTourist', $booking);
        $deadlines->process($booking);

        $booking->refresh()->load(['tour.city', 'tour.guide.guideProfile', 'payment', 'dispute', 'events.actor', 'review', 'report']);

        return view('bookings.show', [
            'booking' => $booking,
            'cancellation' => $this->bookings->cancellationQuote($booking),
            'hasArrived' => $booking->hasValidArrival($booking->tourist_id),
            'guideArrived' => $booking->hasValidArrival($booking->tour->guide_id),
            'problemReasons' => ComplaintReason::duringTour(),
            'complaintReasons' => ComplaintReason::afterTour(),
        ]);
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);

        return $this->attempt(fn () => $this->bookings->cancelByTourist($booking), 'Booking cancelled.');
    }

    /**
     * JSON for the open page of the tourist, the guide or an admin: has anything changed?
     * Also runs this booking's timers, so the page moves on by itself.
     */
    public function status(Booking $booking, Deadlines $deadlines): JsonResponse
    {
        Gate::authorize('view', $booking);
        $deadlines->process($booking);

        return response()->json(['version' => $booking->refresh()->version()]);
    }

    /** Presentation helper (demo mode only): pretend the tour starts now. */
    public function demoStart(Request $request, Booking $booking, TripService $trips): RedirectResponse
    {
        Gate::authorize('participate', $booking);

        return $this->attempt(fn () => $trips->demoStartNow($booking, $request->user()), 'Demo: the tour now starts at this moment. Both of you can now press "I\'ve arrived".');
    }
}
