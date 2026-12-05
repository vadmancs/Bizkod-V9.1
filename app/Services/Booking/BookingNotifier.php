<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Services\Outbox;
use App\Support\Money;

/**
 * Tells the tourist and the guide about the important moments of a booking
 * (as e-mail, with a copy under "Messages"). Called from Lifecycle::log(), so
 * every place that writes one of these events sends the message as well.
 */
class BookingNotifier
{
    public function __construct(private readonly Outbox $outbox) {}

    private const EVENTS = [
        BookingEvent::BOOKED, BookingEvent::CANCELLED, BookingEvent::DISPUTE_OPENED,
        BookingEvent::PAID_OUT, BookingEvent::SPLIT, BookingEvent::REFUNDED,
    ];

    public function notify(Booking $booking, string $event): void
    {
        if (! in_array($event, self::EVENTS, true)) {
            return;
        }

        $booking->loadMissing(['tour.guide', 'tourist']);
        $tour = $booking->tour->title;
        $when = $booking->starts_at->format('D j M Y, H:i');
        $tourist = $booking->tourist;
        $guide = $booking->tour->guide;
        $touristLink = [route('bookings.show', $booking), 'Open my booking'];
        $guideLink = [route('guide.bookings.show', $booking), 'Open the booking'];
        $payment = $booking->payment()->first();   // read fresh: the amounts were just written

        match ($event) {
            BookingEvent::BOOKED => [
                $this->outbox->email($tourist, "Booked: {$tour}", "{$when} with {$guide->name}, meeting point {$booking->meeting_name}.\n".Money::format($booking->price_cents).' is reserved on your card and charged only after the tour.', ...$touristLink),
                $this->outbox->email($guide, "New booking: {$tour}", "{$tourist->name} booked {$booking->party()->label()} for {$when}.", ...$guideLink),
            ],
            BookingEvent::CANCELLED => [
                $this->outbox->email($tourist, "Cancelled: {$tour}", "The booking for {$when} was cancelled. Charged to your card: ".Money::format($payment?->captured_cents ?? 0).'.', ...$touristLink),
                $this->outbox->email($guide, "Cancelled: {$tour}", "The booking of {$tourist->name} for {$when} was cancelled. You receive ".Money::format($payment?->transferred_cents ?? 0).'.', ...$guideLink),
            ],
            BookingEvent::DISPUTE_OPENED => [
                $this->outbox->email($tourist, "Problem report received: {$tour}", 'Nothing is charged until it is decided.', ...$touristLink),
                $this->outbox->email($guide, "A problem was reported: {$tour}", "{$tourist->name} reported a problem with the tour on {$when}. The payout waits until it is decided.", ...$guideLink),
            ],
            BookingEvent::PAID_OUT, BookingEvent::SPLIT, BookingEvent::REFUNDED => [
                $this->outbox->email($tourist, "Payment for {$tour}", 'Charged to your card: '.Money::format($payment?->captured_cents ?? 0).'. Thank you for travelling with a local!'.($event === BookingEvent::REFUNDED ? '' : ' Tell other travellers how it was: open the booking and leave a review.'), ...$touristLink),
                $this->outbox->email($guide, "Payout for {$tour}", $payment?->payout_held
                    ? 'Your share of '.Money::format($payment->transferred_cents).' is held until you complete your payout details.'
                    : 'You receive '.Money::format($payment?->transferred_cents ?? 0).' for the tour on '.$when.'.', ...$guideLink),
            ],
            default => null,
        };
    }
}
