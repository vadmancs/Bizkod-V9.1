@use('App\Support\Money')
<x-layout title="Check and book">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section class="card space-y-4 overflow-hidden p-6">
            <div class="photo-cover -mx-6 -mt-6 h-40" aria-hidden="true"><img src="{{ $tour->photoUrl() }}" alt=""></div>
            <p class="text-sm font-semibold text-mist">Step 2 of 2 · Check and book</p>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ $tour->title }}</h1>
            <dl class="grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                <div><dt class="font-semibold text-mist">When</dt><dd class="text-base">{{ $startsAt->format('l j F Y, H:i') }}</dd></div>
                <div><dt class="font-semibold text-mist">How long</dt><dd class="text-base">{{ $tour->durationLabel() }}</dd></div>
                <div><dt class="font-semibold text-mist">Who</dt><dd class="text-base">{{ $party->label() }} · with {{ $tour->guide->name }}</dd></div>
                <div><dt class="font-semibold text-mist">Meeting point</dt><dd class="text-base">{{ $meeting['name'] }}, {{ $tour->city->name }}</dd></div>
            </dl>
            @if ($input['note'] ?? null)
                <p class="rounded-xl bg-raised p-3 text-sm text-paper/85">Your message: “{{ $input['note'] }}”</p>
            @endif

            <div class="grid gap-4 border-t border-line pt-4 text-sm md:grid-cols-3">
                <div>
                    <p class="font-bold">🔒 You pay after the tour</p>
                    <p class="text-mist">Today the price is only reserved on your card. It is charged when the tour is done, and the guide is paid after that.</p>
                </div>
                <div>
                    <p class="font-bold">↩️ Free cancellation</p>
                    <p class="text-mist">Free until {{ config('booking.full_refund_hours') }} hours before the start. Until {{ config('booking.half_refund_hours') }} hours before, half of the price is charged; later the full price.</p>
                </div>
                <div>
                    <p class="font-bold">🙋 If the guide does not come</p>
                    <p class="text-mist">Nothing is charged. The reservation on your card is released automatically.</p>
                </div>
            </div>
        </section>

        <aside class="card h-fit space-y-3 p-6">
            <h2 class="panel-title">Price</h2>
            <dl class="space-y-1 text-sm">
                <div class="flex justify-between"><dt>{{ $party->adults }} × adult · {{ Money::format($quote['adult']) }}</dt><dd>{{ Money::format($party->adults * $quote['adult']) }}</dd></div>
                @if ($party->children > 0)
                    <div class="flex justify-between"><dt>{{ $party->children }} × child · {{ Money::format($quote['child']) }} <span class="text-mist">(−{{ config('booking.child_discount') * 100 }}%)</span></dt><dd>{{ Money::format($party->children * $quote['child']) }}</dd></div>
                @endif
                @if ($party->babies > 0)
                    <div class="flex justify-between"><dt>{{ $party->babies }} × baby</dt><dd>free</dd></div>
                @endif
                <div class="flex justify-between text-mist"><dt>Booking fee</dt><dd>none</dd></div>
                <div class="flex justify-between border-t border-line pt-2 text-xl font-extrabold"><dt>Total</dt><dd>{{ Money::format($quote['price']) }}</dd></div>
                <div class="flex justify-between text-sun"><dt>Charged today</dt><dd class="font-bold">€0</dd></div>
            </dl>
            <p class="text-xs text-mist">Extras on the day (tickets, food, taxi) are not included unless the tour description says so.</p>

            <form method="POST" action="{{ route('bookings.store', $tour) }}">
                @csrf
                @foreach (['adults', 'children', 'babies', 'tour_slot_id', 'date', 'time', 'note'] as $field)
                    @if ($input[$field] ?? null)
                        <input type="hidden" name="{{ $field }}" value="{{ $input[$field] }}">
                    @endif
                @endforeach
                <button class="btn btn-primary w-full text-base">Book now – pay {{ Money::format($quote['price']) }} after the tour</button>
            </form>
            <p class="text-xs text-mist">Simulated payment: no card details are asked for and no real money moves.</p>
            <a href="{{ route('tours.show', $tour) }}" class="block text-center text-sm font-semibold text-sun underline">Back to the tour</a>
        </aside>
    </div>
</x-layout>
