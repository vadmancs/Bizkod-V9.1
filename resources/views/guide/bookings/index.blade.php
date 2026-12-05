@use('App\Support\Money')
<x-layout title="Bookings">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">Bookings of my tours</h1>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($bookings as $booking)
            <a href="{{ route('guide.bookings.show', $booking) }}" class="card flex flex-col gap-2 p-5 transition hover:shadow-md">
                <x-booking.status :status="$booking->status" class="self-start" />
                <h2 class="text-lg font-bold leading-snug">{{ $booking->tour->title }}</h2>
                <p class="text-sm text-stone-600">{{ $booking->starts_at->format('D j M Y, H:i') }} · {{ $booking->people }} {{ Str::plural('person', $booking->people) }}</p>
                <p class="text-sm text-stone-500">Booked by {{ $booking->tourist->name }}</p>
                <p class="mt-auto pt-2 text-sm">You receive <span class="font-bold">{{ Money::format($booking->payment?->isSettled() ? $booking->payment->transferred_cents : $booking->price_cents) }}</span> <span class="text-teal-800 underline">Open →</span></p>
            </a>
        @empty
            <div class="card p-6 text-stone-600 md:col-span-2">No bookings yet. <a class="font-semibold text-teal-800 underline" href="{{ route('guide.tours.create') }}">Create a tour</a> to get started.</div>
        @endforelse
    </div>
</x-layout>
