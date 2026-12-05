@props(['booking', 'for' => 'tourist'])
@use('App\Support\Money')
{{-- Who pays what, and where the money is right now. --}}
<section class="card space-y-2 p-5">
    <h2 class="panel-title">Payment</h2>
    <dl class="space-y-1 text-sm">
        <div class="flex justify-between"><dt>Tour price</dt><dd>{{ Money::format($booking->price_cents) }}</dd></div>
        <div class="flex justify-between"><dt>Service fee ({{ config('booking.service_fee_rate') * 100 }}%)</dt><dd>{{ Money::format($booking->service_fee_cents) }}</dd></div>
        <div class="flex justify-between border-t border-stone-200 pt-1 font-bold"><dt>{{ $for === 'tourist' ? 'You paid' : 'Tourist paid' }}</dt><dd>{{ Money::format($booking->total_cents) }}</dd></div>
        @if ($booking->payment?->isSettled())
            <div class="flex justify-between pt-2 text-teal-800"><dt>Back to the tourist</dt><dd>{{ Money::format($booking->payment->refunded_cents) }}</dd></div>
            <div class="flex justify-between text-teal-800"><dt>To the guide</dt><dd>{{ Money::format($booking->payment->transferred_cents) }}</dd></div>
            <div class="flex justify-between text-stone-500"><dt>Platform</dt><dd>{{ Money::format($booking->payment->platformCents()) }}</dd></div>
        @elseif ($for === 'guide')
            <div class="flex justify-between pt-2 text-teal-800"><dt>You receive after the tour</dt><dd class="font-bold">{{ Money::format($booking->price_cents) }}</dd></div>
        @endif
    </dl>
    <p class="text-xs text-stone-500">{{ $booking->status->moneyNote() }} Simulated payment: no card details are asked for and no real money moves.</p>
</section>
