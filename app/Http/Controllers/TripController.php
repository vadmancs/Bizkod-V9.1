<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintReason;
use App\Exceptions\BookingException;
use App\Http\Controllers\Concerns\HandlesBookingActions;
use App\Models\Booking;
use App\Services\Booking\DisputeService;
use App\Services\Booking\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** What the tourist does on the day of the tour and in the complaint window after it. */
class TripController extends Controller
{
    use HandlesBookingActions;

    public function __construct(
        private readonly TripService $trips,
        private readonly DisputeService $disputes,
    ) {}

    public function arrive(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        [$lat, $lng, $simulated] = $this->location($request, $booking);

        return $this->attempt(
            fn () => $this->trips->arrive($booking, $request->user(), $lat, $lng, $simulated),
            $lat === null ? 'Arrival saved – but without your location it cannot prove you were there.' : 'Arrival saved.'
        );
    }

    /** Target of the QR code: opens the booking page with the code already filled in. */
    public function scan(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        return redirect()->route('bookings.show', [$booking, 'code' => $data['code']]);
    }

    public function checkIn(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        return $this->attempt(fn () => $this->trips->checkIn($booking, $request->user(), $data['code']), 'Checked in – enjoy your tour!');
    }

    public function cantFindGuide(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);

        return $this->attempt(fn () => $this->trips->cantFindGuide($booking, $request->user()), 'Reported. Our team will look at it; your payment is locked until then.');
    }

    public function objectToNoShow(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);

        return $this->attempt(fn () => $this->trips->objectToNoShow($booking, $request->user()), 'Objection sent. Our team will decide.');
    }

    public function flagProblem(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        $data = $request->validate(['reason' => ['required', Rule::in(array_column(ComplaintReason::duringTour(), 'value'))]]);
        [$lat, $lng] = $this->location($request, $booking);

        return $this->attempt(
            fn () => $this->trips->flagProblem($booking, $request->user(), ComplaintReason::from($data['reason']), $lat, $lng),
            'Reported with time and place. The guide has been told. The payout is paused until this is resolved.'
        );
    }

    public function withdrawProblem(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);

        return $this->attempt(fn () => $this->trips->withdrawProblem($booking, $request->user()), 'Report withdrawn. Enjoy the rest of the tour!');
    }

    public function checkOut(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        return $this->attempt(fn () => $this->trips->checkOut($booking, $request->user(), $data['code']), 'Checked out. Thank you!');
    }

    public function confirmOk(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);

        return $this->attempt(fn () => $this->trips->confirmOk($booking, $request->user()), 'Thank you! The guide will be paid sooner.');
    }

    public function complain(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_column(ComplaintReason::afterTour(), 'value'))],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $rejection = $this->disputes->fileComplaint($booking, $request->user(), ComplaintReason::from($data['reason']), $data['description'] ?? null);
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return $rejection === null
            ? back()->with('status', 'Complaint received. The payout is locked while it is looked at.')
            : back()->withErrors(['booking' => $rejection]);
    }

    public function acceptOffer(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsTourist', $booking);

        return $this->attempt(fn () => $this->disputes->acceptOffer($booking, $request->user()), 'Offer accepted. The dispute is closed.');
    }
}
