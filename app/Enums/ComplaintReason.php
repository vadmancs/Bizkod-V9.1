<?php

namespace App\Enums;

/** Why a tourist reports a problem – during the tour or in the complaint window after it. */
enum ComplaintReason: string
{
    case Abandoned = 'abandoned';
    case Shorter = 'shorter';
    case Late = 'late';
    case MissingItem = 'missing_item';
    case ExtraMoney = 'extra_money';
    case Safety = 'safety';
    case Other = 'other';
    case Disliked = 'disliked';

    // Opened by the system, not chosen in a form:
    case GuideNotFound = 'guide_not_found';
    case NoShowObjection = 'no_show_objection';

    public function label(): string
    {
        return match ($this) {
            self::Abandoned => 'The guide left me',
            self::Shorter => 'The tour was much shorter than agreed',
            self::Late => 'The guide was very late',
            self::MissingItem => 'A promised part of the tour was missing',
            self::ExtraMoney => 'The guide asked for extra money',
            self::Safety => 'Safety problem',
            self::Other => 'Something else',
            self::Disliked => 'I did not enjoy it',
            self::GuideNotFound => 'The tourist could not find the guide at the meeting point',
            self::NoShowObjection => 'The tourist says they were at the meeting point',
        };
    }

    /** Reasons offered in the "There is a problem" button during the tour. */
    public static function duringTour(): array
    {
        return [self::Abandoned, self::ExtraMoney, self::Safety, self::Other];
    }

    /** Reasons offered in the complaint form after the tour. */
    public static function afterTour(): array
    {
        return [self::Abandoned, self::Shorter, self::Late, self::MissingItem, self::ExtraMoney, self::Safety, self::Disliked];
    }

    /** These go straight to an admin: no automatic decision, no private settlement. */
    public function needsAdmin(): bool
    {
        return in_array($this, [self::Safety, self::GuideNotFound, self::NoShowObjection], true);
    }
}
