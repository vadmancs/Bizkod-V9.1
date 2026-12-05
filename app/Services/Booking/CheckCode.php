<?php

namespace App\Services\Booking;

use App\Models\Booking;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * The code on the guide's phone that proves guide and tourist are together.
 *
 * It is a 6-digit number (also shown as a QR code) calculated from the
 * booking, the purpose and the current 30-second time step, signed with the
 * app's secret key. It changes every 30 seconds, so a screenshot sent to
 * someone far away is useless a moment later, and nothing has to be stored.
 */
class CheckCode
{
    public const CHECK_IN = 'checkin';

    public const CHECK_OUT = 'checkout';

    public function current(Booking $booking, string $purpose): string
    {
        return $this->at($booking, $purpose, $this->step());
    }

    /** Accepts the current code and the one just before it (the tourist needs a moment to type). */
    public function isValid(Booking $booking, string $purpose, string $code): bool
    {
        $step = $this->step();

        // hash_equals compares in constant time, so response time leaks nothing about the code.
        return hash_equals($this->at($booking, $purpose, $step), $code)
            || hash_equals($this->at($booking, $purpose, $step - 1), $code);
    }

    public function secondsLeft(): int
    {
        return config('booking.code_rotation') - (now()->getTimestamp() % config('booking.code_rotation'));
    }

    /** A QR image of a link; scanning it with a phone camera opens the tourist's booking page with the code filled in. */
    public function qrSvg(string $url): string
    {
        $renderer = new ImageRenderer(new RendererStyle(260, 1), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($url);
    }

    private function step(): int
    {
        return intdiv(now()->getTimestamp(), config('booking.code_rotation'));
    }

    private function at(Booking $booking, string $purpose, int $step): string
    {
        $hash = hash_hmac('sha256', "{$booking->id}|{$purpose}|{$step}", config('app.key'));

        return str_pad((string) (hexdec(substr($hash, 0, 8)) % 1_000_000), 6, '0', STR_PAD_LEFT);
    }
}
