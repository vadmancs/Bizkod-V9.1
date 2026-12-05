@use('App\Enums\BookingStatus')
<x-layout title="Requests">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">Booking requests</h1>
    <div class="space-y-4">
        @forelse ($bookings as $booking)
            @php $confirmed = in_array($booking->status, [BookingStatus::Paid, BookingStatus::Completed]); @endphp
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-lg font-bold">{{ $booking->tour->title }}</p>
                        <p class="text-sm text-stone-600">{{ $booking->starts_at->format('l j F Y, H:i') }} · {{ $booking->people }} {{ Str::plural('person', $booking->people) }} · requested by {{ $booking->tourist->name }}</p>
                    </div>
                    <span @class(['chip', 'chip-verified' => $confirmed, 'chip-reason' => $booking->status === BookingStatus::Pending])>{{ $booking->status->label() }}</span>
                </div>

                @if ($booking->note)
                    <p class="mt-2 rounded-xl bg-stone-100 p-3 text-sm text-stone-700">“{{ $booking->note }}”</p>
                @endif

                <p class="mt-3 text-sm text-stone-600">Total {{ $booking->totalLabel() }} · you receive <span class="font-bold text-stone-900">{{ $booking->payoutLabel() }}</span> after the {{ config('marketplace.platform_fee_rate') * 100 }}% platform fee</p>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($booking->status === BookingStatus::Pending)
                        <form method="POST" action="{{ route('guide.bookings.accept', $booking) }}">@csrf <button class="btn btn-primary">Accept</button></form>
                        <form method="POST" action="{{ route('guide.bookings.decline', $booking) }}">@csrf <button class="btn btn-danger">Decline</button></form>
                    @elseif ($booking->status === BookingStatus::Paid && $booking->starts_at->isPast())
                        <form method="POST" action="{{ route('guide.bookings.complete', $booking) }}">@csrf <button class="btn btn-primary">Mark as completed</button></form>
                    @endif
                </div>

                @if ($confirmed)
                    {{-- Contact details are only shared once the booking is paid. --}}
                    <p class="mt-3 rounded-xl bg-teal-50 p-3 text-sm text-teal-900">✔ Paid ({{ $booking->payment?->status }}). Contact your guest: <span class="font-semibold">{{ $booking->tourist->email }}</span></p>
                @endif
            </div>
        @empty
            <div class="card p-6 text-stone-600">No requests yet. <a class="font-semibold text-teal-800 underline" href="{{ route('guide.tours.create') }}">Create a tour</a> to get started.</div>
        @endforelse
    </div>
</x-layout>
