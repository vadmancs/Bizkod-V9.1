<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Concerns\HandlesBookingActions;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Message;
use App\Services\Booking\DisputeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The admin looks at the evidence of a dispute and decides who gets the money. */
class DisputeController extends Controller
{
    use HandlesBookingActions;

    public function index(): View
    {
        $with = ['booking.tour.guide', 'booking.tourist'];

        return view('admin.disputes.index', [
            'open' => Dispute::open()->with($with)->orderByDesc('needs_admin')->oldest()->get(),
            'resolved' => Dispute::whereNotNull('resolved_at')->with($with)->latest('resolved_at')->limit(30)->get(),
            'stats' => [
                'Bookings' => Booking::count(),
                'Completed, guide paid' => Booking::where('status', BookingStatus::PaidOut)->count(),
                'Refunded or split' => Booking::whereIn('status', [BookingStatus::Refunded, BookingStatus::Partial])->count(),
                'Open disputes' => Dispute::open()->count(),
            ],
        ]);
    }

    public function show(Dispute $dispute): View
    {
        $dispute->load(['booking.tour.guide.guideProfile', 'booking.tourist', 'booking.payment', 'booking.events.actor', 'decider']);
        $booking = $dispute->booking;

        return view('admin.disputes.show', [
            'dispute' => $dispute,
            'booking' => $booking,
            // Patterns matter: one complaint is an accident, several are a habit.
            'guideHistory' => $this->history($booking->tour->guide->guideBookings()),
            'touristHistory' => $this->history($booking->tourist->bookings()),
            // What the two wrote to each other is part of the evidence (the terms say so).
            'chat' => Message::whereIn('conversation_id', Conversation::where('guide_id', $booking->tour->guide_id)->where('tourist_id', $booking->tourist_id)->select('id'))
                ->with('sender')->latest('id')->limit(40)->get()->reverse()->values(),
        ]);
    }

    public function decide(Request $request, Dispute $dispute, DisputeService $disputes): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['paid_out', 'partial', 'refunded'])],
            'refund_percent' => ['nullable', 'required_if:decision,partial', 'integer', 'between:1,99'],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        return $this->attempt(
            fn () => $disputes->decide($dispute, $request->user(), $data['decision'], isset($data['refund_percent']) ? (int) $data['refund_percent'] : null, $data['note']),
            'Decision saved and the money moved.'
        );
    }

    /** @return array<string, int> */
    private function history($bookings): array
    {
        return [
            'Bookings' => (clone $bookings)->count(),
            'Disputes' => (clone $bookings)->has('dispute')->count(),
            'Lost disputes / refunds' => (clone $bookings)->whereIn('bookings.status', [BookingStatus::Refunded, BookingStatus::Partial])->count(),
        ];
    }
}
