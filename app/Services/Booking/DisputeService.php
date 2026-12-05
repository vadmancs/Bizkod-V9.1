<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Enums\ComplaintReason;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Dispute;
use App\Models\User;

/**
 * Complaints and disputes. Money is only returned for reasons that can be
 * checked ("the guide left"), never for taste ("it was boring" is a review).
 *
 * A dispute goes through up to three steps:
 *   1. automatic decision, when the recorded data is clear;
 *   2. agreement: the guide offers a partial refund, the tourist accepts;
 *   3. a person (admin) decides: pay the guide, refund the tourist, or split.
 */
class DisputeService
{
    public function __construct(
        private readonly Lifecycle $lifecycle,
        private readonly Settlement $settlement,
    ) {}

    /**
     * The tourist complains in the complaint window after the tour.
     * Returns null when a dispute was opened, or the reason the complaint was rejected.
     */
    public function fileComplaint(Booking $booking, User $tourist, ComplaintReason $reason, ?string $description): ?string
    {
        $rejection = null;

        $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist, $reason, $description, &$rejection) {
            $this->lifecycle->expect($booking, BookingStatus::Finished);

            if ($booking->complaint_deadline->isPast()) {
                throw new BookingException('The time to report a problem with this tour is over.');
            }

            // Step 1: automatic decisions where the data is clear.
            $rejection = match (true) {
                $reason === ComplaintReason::Disliked => 'Not enjoying a tour is not a reason for a refund – but please say so in your review.',
                $reason === ComplaintReason::Abandoned && $booking->closed_by === 'qr' => 'You and the guide checked out together at the end, so the tour was not abandoned.',
                default => null,
            };

            if ($rejection !== null) {
                $this->lifecycle->log($booking, BookingEvent::COMPLAINT_REJECTED, $tourist, ['reason' => $reason->label(), 'why' => $rejection]);

                return;
            }

            $this->open($booking, 'tourist', $reason, $description);
        });

        return $rejection;
    }

    /** Lock the payout and open a dispute. Must be called inside Lifecycle::locked(). */
    public function open(Booking $booking, string $openedBy, ComplaintReason $reason, ?string $description = null): Dispute
    {
        $this->lifecycle->move($booking, BookingStatus::Dispute);

        $dispute = $booking->dispute()->create([
            'opened_by' => $openedBy,
            'reason' => $reason,
            'description' => $description,
            // Some cases always need a person: safety, conflicting evidence, large amounts.
            'needs_admin' => $reason->needsAdmin() || $booking->total_cents > config('booking.admin_review_over_cents'),
        ]);

        $this->lifecycle->log($booking, BookingEvent::DISPUTE_OPENED, $openedBy === 'tourist' ? $booking->tourist : null, ['reason' => $reason->label()]);

        return $dispute;
    }

    /** Step 2: the guide offers to give back part (or all) of the money. */
    public function offerRefund(Booking $booking, User $guide, int $percent): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($guide, $percent) {
            $dispute = $this->openDispute($booking);

            if ($dispute->needs_admin) {
                throw new BookingException('This dispute is decided by our team, so no offer can be made.');
            }
            if ($percent < 5 || $percent > 100) {
                throw new BookingException('The offer must be between 5% and 100%.');
            }

            $dispute->update(['offer_percent' => $percent]);
            $this->lifecycle->log($booking, BookingEvent::OFFER_MADE, $guide, ['refund' => "{$percent}%"]);
        });
    }

    public function acceptOffer(Booking $booking, User $tourist): Booking
    {
        return $this->lifecycle->locked($booking, function (Booking $booking) use ($tourist) {
            $dispute = $this->openDispute($booking);

            if ($dispute->offer_percent === null) {
                throw new BookingException('There is no offer to accept.');
            }

            $this->lifecycle->log($booking, BookingEvent::OFFER_ACCEPTED, $tourist);
            $this->resolve($booking, $dispute, 'agreed', $dispute->offer_percent, 'Agreed between guide and tourist');
        });
    }

    /** Step 3: a person decides, looking at the evidence log. */
    public function decide(Dispute $dispute, User $admin, string $decision, ?int $refundPercent, ?string $note): Booking
    {
        return $this->lifecycle->locked($dispute->booking, function (Booking $booking) use ($admin, $decision, $refundPercent, $note) {
            $dispute = $this->openDispute($booking);

            $percent = match ($decision) {
                'paid_out' => 0,
                'refunded' => 100,
                'partial' => $refundPercent ?? throw new BookingException('Please enter how much the tourist gets back.'),
                default => throw new BookingException('Unknown decision.'),
            };

            $this->lifecycle->log($booking, BookingEvent::ADMIN_DECISION, $admin, array_filter(['note' => $note]));
            $this->resolve($booking, $dispute, $decision, $percent, 'Decided by our team', $admin, $note);
        });
    }

    private function resolve(Booking $booking, Dispute $dispute, string $resolution, int $refundPercent, string $why, ?User $admin = null, ?string $note = null): void
    {
        match (true) {
            $refundPercent <= 0 => $this->settlement->payOutGuide($booking, $why, $admin),
            $refundPercent >= 100 => $this->settlement->refundTourist($booking, $why, $admin),
            default => $this->settlement->split($booking, $refundPercent, $why, $admin),
        };

        $dispute->update([
            'resolution' => $resolution,
            'refund_percent' => $refundPercent,
            'decided_by' => $admin?->id,
            'decision_note' => $note,
            'resolved_at' => now(),
        ]);
    }

    private function openDispute(Booking $booking): Dispute
    {
        $this->lifecycle->expect($booking, BookingStatus::Dispute);

        return $booking->dispute()->lockForUpdate()->firstOrFail();
    }
}
