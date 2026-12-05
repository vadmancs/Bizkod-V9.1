<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\GuideProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Reviews. A review belongs to one booking, so every review on the site comes
 * from somebody who really went on the tour ("100% verified reviews").
 * The guide's average is always calculated from the review rows – it is never
 * typed in or changed by hand.
 */
class ReviewService
{
    public function add(Booking $booking, int $rating, ?string $comment): Review
    {
        if (! $booking->canBeReviewed()) {
            throw new BookingException('This booking cannot be reviewed.');
        }

        try {
            return DB::transaction(function () use ($booking, $rating, $comment) {
                $review = $booking->review()->create([
                    'tour_id' => $booking->tour_id, 'guide_id' => $booking->tour->guide_id, 'tourist_id' => $booking->tourist_id,
                    'rating' => $rating, 'comment' => $comment ?: null,
                ]);
                $this->refresh($review->guide_id);

                return $review;
            });
        } catch (UniqueConstraintViolationException) {
            // Two clicks at the same moment: the database lets only one review per booking in.
            throw new BookingException('You have already reviewed this booking.');
        }
    }

    /** The guide's public answer to a review of their own tour. It can be changed later. */
    public function reply(Review $review, User $guide, string $text): void
    {
        if ($review->guide_id !== $guide->id) {
            throw new BookingException('You can only answer reviews of your own tours.');
        }

        $review->update(['reply' => trim($text), 'replied_at' => now()]);
    }

    /** Recalculate a guide's average and number of reviews from the review rows. */
    public function refresh(int $guideId): void
    {
        $stats = Review::where('guide_id', $guideId)->selectRaw('COUNT(*) AS n, COALESCE(AVG(rating), 0) AS average')->toBase()->first();

        GuideProfile::where('user_id', $guideId)->toBase()->update(['rating_count' => (int) $stats->n, 'rating_avg' => round((float) $stats->average, 2)]);
    }
}
