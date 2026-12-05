@use('App\Support\Money')
<x-layout title="My trips">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">My trips</h1>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($bookings as $booking)
            <a href="{{ route('bookings.show', $booking) }}" class="card card-link flex flex-col overflow-hidden">
                <div class="photo-cover h-28"><img src="{{ $booking->tour->photoUrl() }}" alt="" loading="lazy"></div>
                <div class="flex flex-1 flex-col gap-2 p-5">
                <span class="flex flex-wrap items-center gap-2">
                    <x-booking.status :status="$booking->status" />
                    @if ($booking->review) <span class="chip">★ {{ $booking->review->rating }} – your review</span>
                    @elseif ($booking->hasAttendance() && in_array($booking->status->value, ['paid_out', 'partial'], true)) <span class="chip chip-reason">★ Leave a review</span> @endif
                </span>
                <h2 class="text-lg font-bold leading-snug">{{ $booking->tour->title }}</h2>
                <p class="text-sm text-mist">{{ $booking->starts_at->format('D j M Y, H:i') }} · {{ $booking->party()->label() }}</p>
                <p class="text-sm text-mist">{{ $booking->tour->city->name }} · with {{ $booking->tour->guide->name }}</p>
                <p class="mt-auto pt-2 text-sm"><span class="font-bold">{{ Money::format($booking->payment?->isSettled() ? $booking->payment->captured_cents : $booking->price_cents) }}</span> <span class="link">Open →</span></p>
                </div>
            </a>
        @empty
            <div class="card p-6 text-mist md:col-span-2">Nothing booked yet. <a class="font-semibold text-sun underline" href="{{ route('discover') }}">Find a tour</a> or <a class="font-semibold text-sun underline" href="{{ route('swipe.index') }}">swipe for ideas</a>.</div>
        @endforelse
    </div>
</x-layout>
