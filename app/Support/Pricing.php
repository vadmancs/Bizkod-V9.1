<?php

namespace App\Support;

/**
 * All price arithmetic in one place. Amounts are in cents.
 *
 *   adult  = the tour price
 *   child  = the tour price minus the child discount (50%)
 *   baby   = free
 *   platform fee = 10% of the price of the people who really came, paid by the guide
 */
class Pricing
{
    public static function childPrice(int $adultPriceCents): int
    {
        return (int) round($adultPriceCents * (1 - config('booking.child_discount')));
    }

    /** Price of a number of adults and children. */
    public static function price(int $adultPriceCents, int $adults, int $children): int
    {
        return $adults * $adultPriceCents + $children * self::childPrice($adultPriceCents);
    }

    /** The platform's fee for the people who came. */
    public static function fee(int $adultPriceCents, int $adults, int $children): int
    {
        return (int) round(self::price($adultPriceCents, $adults, $children) * config('booking.platform_fee_rate'));
    }
}
