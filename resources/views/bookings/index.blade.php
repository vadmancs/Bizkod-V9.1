@use('App\Support\Money')
<x-layout title="My trips">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">My trips</h1>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($bookings as $booking)
            <a href="{{ route('bookings.show', $booking) }}" class="card flex flex-col gap-2 p-5 transition hover:shadow-md">
                <x-booking.status :status="$booking->status" class="self-start" />
                <h2 class="text-lg font-bold leading-snug">{{ $booking->tour->title }}</h2>
                <p class="text-sm text-stone-600">{{ $booking->starts_at->format('D j M Y, H:i') }} · {{ $booking->party()->label() }}</p>
                <p class="text-sm text-stone-500">{{ $booking->tour->city->name }} · with {{ $booking->tour->guide->name }}</p>
                <p class="mt-auto pt-2 text-sm"><span class="font-bold">{{ Money::format($booking->payment?->isSettled() ? $booking->payment->captured_cents : $booking->price_cents) }}</span> <span class="text-teal-800 underline">Open →</span></p>
            </a>
        @empty
            <div class="card p-6 text-stone-600 md:col-span-2">Nothing booked yet. <a class="font-semibold text-teal-800 underline" href="{{ route('discover') }}">Find a tour</a> or <a class="font-semibold text-teal-800 underline" href="{{ route('swipe.index') }}">swipe for ideas</a>.</div>
        @endforelse
    </div>
</x-layout>
