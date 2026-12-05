@props(['booking'])
@if (config('booking.demo_mode') && $booking->status === \App\Enums\BookingStatus::Booked && ! $booking->isCheckinOpen())
    <form method="POST" action="{{ route('bookings.demo-start', $booking) }}" class="rounded-xl border border-dashed border-amber-400/40 bg-amber-400/10 p-3 text-sm">
        @csrf
        <p class="text-amber-200"><span class="font-bold">Demo mode.</span> The “I've arrived” button appears {{ config('booking.checkin_opens_before') / 60 }} minutes before the start. To show it now:</p>
        <button class="btn mt-2">⏩ Move the start time to now</button>
    </form>
@endif
