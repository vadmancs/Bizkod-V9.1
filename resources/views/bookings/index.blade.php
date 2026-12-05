@use('App\Enums\BookingStatus')
<x-layout title="My trips">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">My trips</h1>
    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <a class="text-lg font-bold text-teal-800 underline" href="{{ route('tours.show', $booking->tour) }}">{{ $booking->tour->title }}</a>
                        <p class="text-sm text-stone-600">{{ $booking->starts_at->format('l j F Y, H:i') }} · {{ $booking->people }} {{ Str::plural('person', $booking->people) }} · {{ $booking->tour->city->name }} · with {{ $booking->tour->guide->name }}</p>
                    </div>
                    <span @class(['chip', 'chip-verified' => in_array($booking->status, [BookingStatus::Paid, BookingStatus::Completed]), 'chip-reason' => $booking->status === BookingStatus::Accepted])>{{ $booking->status->label() }}</span>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <span class="font-bold">{{ $booking->totalLabel() }}</span>

                    @if ($booking->status === BookingStatus::Accepted)
                        <form method="POST" action="{{ route('bookings.pay', $booking) }}">
                            @csrf
                            <button class="btn btn-primary">Pay {{ $booking->totalLabel() }} (demo)</button>
                        </form>
                    @endif
                    @if (in_array($booking->status, [BookingStatus::Pending, BookingStatus::Accepted]))
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                            @csrf
                            <button class="btn btn-danger">Cancel</button>
                        </form>
                    @endif
                </div>

                @if ($booking->status === BookingStatus::Accepted)
                    <p class="mt-2 text-xs text-stone-500">Simulated payment: no card details are asked for or stored, and no real money moves.</p>
                @endif
                @if (in_array($booking->status, [BookingStatus::Paid, BookingStatus::Completed]))
                    <p class="mt-3 rounded-xl bg-teal-50 p-3 text-sm text-teal-900">
                        ✔ Confirmed. Contact your guide: <span class="font-semibold">{{ $booking->tour->guide->email }}</span>
                        · Payment reference {{ $booking->payment?->reference }}
                    </p>
                @endif
            </div>
        @empty
            <div class="card p-6 text-stone-600">Nothing booked yet. <a class="font-semibold text-teal-800 underline" href="{{ route('discover') }}">Find a tour</a> or <a class="font-semibold text-teal-800 underline" href="{{ route('swipe.index') }}">swipe for ideas</a>.</div>
        @endforelse
    </div>
</x-layout>
