<?php

namespace App\Http\Controllers\Guide;

use App\Enums\BookingStatus;
use App\Http\Controllers\Concerns\HandlesBookingActions;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\BookingService;
use App\Services\Booking\CheckCode;
use App\Services\Booking\Deadlines;
use App\Services\Booking\DisputeService;
use App\Services\Booking\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The guide's side of a booking. */
class BookingController extends Controller
{
    use HandlesBookingActions;

    public function __construct(
        private readonly TripService $trips,
        private readonly CheckCode $codes,
    ) {}

    public function index(Request $request, Deadlines $deadlines): View
    {
        $deadlines->process();

        return view('guide.bookings.index', [
            'bookings' => $request->user()->guideBookings()->with(['tour', 'tourist', 'payment'])->latest('starts_at')->get(),
        ]);
    }

    public function show(Booking $booking, Deadlines $deadlines): View
    {
        Gate::authorize('actAsGuide', $booking);
        $deadlines->process($booking);

        $booking->refresh()->load(['tour.city', 'tourist', 'payment', 'dispute', 'events.actor']);

        return view('guide.bookings.show', [
            'booking' => $booking,
            'showCode' => $booking->status === BookingStatus::InProgress,
            'hasArrived' => $booking->hasValidArrival($booking->tour->guide_id),
            'guests' => $this->guests($booking),
        ]);
    }

    /** JSON: the 6-digit check-out code that is valid right now, for the guide's screen only. */
    public function code(Booking $booking): JsonResponse
    {
        Gate::authorize('actAsGuide', $booking);
        $running = $booking->status === BookingStatus::InProgress;

        // No code is needed any more (e.g. the tour just finished): tell the page to stop asking.
        return response()
            ->json([
                'code' => $running ? $this->codes->current($booking) : null,
                'seconds_left' => $this->codes->secondsLeft(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /** The same code as a QR image. Scanning it opens the tourist's booking page with the code filled in. */
    public function qr(Booking $booking): Response
    {
        Gate::authorize('actAsGuide', $booking);
        abort_unless($booking->status === BookingStatus::InProgress, 404);

        $link = route('trip.scan', [$booking, 'code' => $this->codes->current($booking)]);

        return response($this->codes->qrSvg($link), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']);
    }

    public function arrive(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsGuide', $booking);
        [$lat, $lng, $simulated] = $this->location($request, $booking);

        return $this->attempt(
            fn () => $this->trips->arrive($booking, $request->user(), $lat, $lng, $simulated),
            $lat === null ? 'Arrival saved – but without your location it cannot prove you were there.' : 'Arrival saved.'
        );
    }

    /** Start the tour: for everybody, or (force) without the guests who did not arrive. */
    public function start(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsGuide', $booking);
        $data = $request->validate([
            'force' => ['sometimes', 'boolean'],
            // How many people of each booking really came. The service only accepts bookings of this start.
            'attended' => ['sometimes', 'array', 'max:40'],
            'attended.*.adults' => ['required', 'integer', 'between:0,30'],
            'attended.*.children' => ['required', 'integer', 'between:0,30'],
        ]);

        return $this->attempt(
            fn () => $this->trips->startByGuide($booking, $request->user(), (bool) ($data['force'] ?? false), $data['attended'] ?? []),
            'The tour has started. Have a great time!'
        );
    }

    public function end(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('actAsGuide', $booking);
        [$lat, $lng] = $this->location($request, $booking);

        return $this->attempt(fn () => $this->trips->endByGuide($booking, $request->user(), $lat, $lng), 'Tour ended. The tourist is asked to confirm.');
    }

    public function cancel(Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('actAsGuide', $booking);

        return $this->attempt(fn () => $bookings->cancelByGuide($booking), 'Booking cancelled. The tourist is not charged.');
    }

    public function offer(Request $request, Booking $booking, DisputeService $disputes): RedirectResponse
    {
        Gate::authorize('actAsGuide', $booking);
        $data = $request->validate(['percent' => ['required', 'integer', Rule::in([10, 25, 50, 75, 100])]]);

        return $this->attempt(fn () => $disputes->offerRefund($booking, $request->user(), (int) $data['percent']), 'Offer sent to the tourist.');
    }

    /**
     * The guests the guide meets at this start: every open booking of the same
     * group date, or only this booking for a private tour.
     *
     * @return Collection<int, array{booking: Booking, arrived: bool}>
     */
    private function guests(Booking $booking): Collection
    {
        if ($booking->status !== BookingStatus::Booked) {
            return collect();
        }

        $party = $booking->tour_slot_id === null
            ? collect([$booking])
            : Booking::with('tourist')->where('tour_slot_id', $booking->tour_slot_id)->where('status', BookingStatus::Booked)->orderBy('id')->get();

        return $party->map(fn (Booking $guest) => ['booking' => $guest, 'arrived' => $guest->hasValidArrival($guest->tourist_id)]);
    }
}
