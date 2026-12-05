@props(['booking', 'for' => 'tourist'])
@use('App\Support\Money')
@use('App\Support\Party')
@use('App\Support\Pricing')
{{-- Who pays what, and where the money is right now. Nothing is charged before the tour is done. --}}
@php
    $payment = $booking->payment;
    $settled = (bool) $payment?->isSettled();
    $childPrice = Pricing::childPrice($booking->unit_price_cents);
    $feeRate = config('booking.platform_fee_rate') * 100;
@endphp
<section class="card space-y-2 p-5">
    <h2 class="panel-title">Payment</h2>
    <dl class="space-y-1 text-sm">
        <div class="flex justify-between"><dt>{{ $booking->adults }} × adult · {{ Money::format($booking->unit_price_cents) }}</dt><dd>{{ Money::format($booking->adults * $booking->unit_price_cents) }}</dd></div>
        @if ($booking->children > 0)
            <div class="flex justify-between"><dt>{{ $booking->children }} × child · {{ Money::format($childPrice) }}</dt><dd>{{ Money::format($booking->children * $childPrice) }}</dd></div>
        @endif
        @if ($booking->babies > 0)
            <div class="flex justify-between"><dt>{{ $booking->babies }} × baby</dt><dd>free</dd></div>
        @endif
        <div class="flex justify-between border-t border-stone-200 pt-1 font-bold"><dt>Tour price</dt><dd>{{ Money::format($booking->price_cents) }}</dd></div>

        @if ($booking->hasAttendance())
            <div class="flex justify-between pt-2"><dt>Came on the tour <span class="text-stone-500">(counted by the guide)</span></dt><dd class="font-semibold">{{ Party::describe($booking->attended_adults, $booking->attended_children) }}</dd></div>
        @endif

        @if ($settled)
            <div class="flex justify-between pt-2 text-teal-800"><dt>{{ $for === 'tourist' ? 'Charged to your card' : 'Charged to the tourist' }}</dt><dd class="font-bold">{{ Money::format($payment->captured_cents) }}</dd></div>
            @if ($payment->released_cents > 0)
                <div class="flex justify-between text-teal-800"><dt>Not charged (reservation released)</dt><dd>{{ Money::format($payment->released_cents) }}</dd></div>
            @endif
            @if ($for !== 'tourist')
                <div class="flex justify-between text-stone-500"><dt>Platform fee ({{ $feeRate }}% for the people who came)</dt><dd>−{{ Money::format($payment->platformCents()) }}</dd></div>
                <div class="flex justify-between text-teal-800"><dt>{{ $for === 'guide' ? 'You received' : 'To the guide' }}</dt><dd class="font-bold">{{ Money::format($payment->transferred_cents) }}</dd></div>
            @endif
        @else
            <div class="flex justify-between pt-2 text-teal-800"><dt>Reserved on {{ $for === 'tourist' ? 'your' : 'the tourist\'s' }} card</dt><dd class="font-bold">{{ Money::format($payment?->amount_cents ?? $booking->price_cents) }}</dd></div>
            <div class="flex justify-between text-teal-800"><dt>Charged so far</dt><dd>€0</dd></div>
            @if ($for !== 'tourist')
                <div class="flex justify-between pt-2 text-stone-500"><dt>Platform fee ({{ $feeRate }}% {{ $booking->hasAttendance() ? 'for the people who came' : 'if everybody comes' }})</dt><dd>−{{ Money::format($booking->price_cents - $booking->expectedPayoutCents()) }}</dd></div>
                <div class="flex justify-between text-teal-800"><dt>{{ $for === 'guide' ? 'You receive after the tour' : 'Guide receives' }}</dt><dd class="font-bold">{{ Money::format($booking->expectedPayoutCents()) }}</dd></div>
            @endif
        @endif
    </dl>
    <p class="text-xs text-stone-500">{{ $booking->status->moneyNote() }} Simulated payment: no card details are asked for and no real money moves.</p>
</section>
