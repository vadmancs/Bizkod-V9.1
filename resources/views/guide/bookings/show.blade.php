@use('App\Enums\BookingStatus')
@use('App\Support\Money')
<x-layout :title="$booking->tour->title">
    @php $dispute = $booking->dispute; @endphp

    <div data-live data-status-url="{{ route('bookings.status', $booking) }}" data-version="{{ $booking->version() }}"
        class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">

        <div class="space-y-4">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <a class="text-sm font-semibold text-teal-800 underline" href="{{ route('guide.bookings.index') }}">← Bookings</a>
                        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ $booking->tour->title }}</h1>
                    </div>
                    <x-booking.status :status="$booking->status" class="text-sm" />
                </div>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                    <div><dt class="font-semibold text-stone-500">When</dt><dd class="text-base">{{ $booking->starts_at->format('l j F Y') }}<br>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</dd></div>
                    <div><dt class="font-semibold text-stone-500">Meeting point</dt><dd class="text-base">{{ $booking->meeting_name }}, {{ $booking->tour->city->name }}</dd></div>
                    <div><dt class="font-semibold text-stone-500">People</dt><dd class="text-base">{{ $booking->people }}</dd></div>
                    <div><dt class="font-semibold text-stone-500">Your guest</dt><dd class="text-base">{{ $booking->tourist->name }}<br><span class="text-sm">{{ $booking->tourist->email }}</span></dd></div>
                </dl>
                @if ($booking->note)
                    <p class="mt-4 rounded-xl bg-stone-100 p-3 text-sm text-stone-700">Message from your guest: “{{ $booking->note }}”</p>
                @endif
            </section>

            {{-- The rotating code: shown while check-in is open (to start) and during the tour (to finish). --}}
            @if ($purpose)
                <section class="card p-6">
                    <h2 class="panel-title">{{ $purpose === 'checkin' ? 'Start the tour: show this to your guest' : 'Finish the tour: show this to your guest' }}</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-6" data-code-url="{{ route('guide.bookings.code', $booking) }}" data-qr-url="{{ route('guide.bookings.qr', $booking) }}">
                        <img class="size-44 rounded-xl border border-stone-200 bg-white p-1" alt="QR code for your guest to scan" src="{{ route('guide.bookings.qr', $booking) }}" data-qr>
                        <div>
                            <p class="font-mono text-5xl font-black tracking-[0.2em] text-teal-800" data-code>······</p>
                            <p class="mt-1 text-sm text-stone-500">New code in <span data-code-seconds>–</span> s. A screenshot is useless a moment later.</p>
                            <p class="mt-2 max-w-md text-sm text-stone-600">
                                @if ($purpose === 'checkin')
                                    Your guest scans the QR code or types the number. That proves you met.
                                @else
                                    Checking out together is the strongest proof – and you are paid after {{ config('booking.complaint_window.qr') >= 3600 ? (config('booking.complaint_window.qr') / 3600).' hours' : config('booking.complaint_window.qr').' seconds' }} instead of {{ config('booking.complaint_window.button') >= 3600 ? (config('booking.complaint_window.button') / 3600).' hours' : config('booking.complaint_window.button').' seconds' }}.
                                @endif
                            </p>
                        </div>
                    </div>
                </section>
            @endif

            @if ($booking->status === BookingStatus::Booked)
                @if ($booking->isCheckinOpen())
                    <section class="card space-y-3 p-6">
                        <h2 class="panel-title">Tell us you are at the meeting point @if ($hasArrived) <span class="chip chip-good">✔ confirmed</span> @endif</h2>
                        <p class="text-sm text-stone-600">Whoever receives the money has to prove they were there. If you and your guest do not check in together by
                            <span class="font-semibold">{{ $booking->checkinClosesAt()->format('H:i:s') }}</span> (<span data-countdown="{{ $booking->checkinClosesAt()->toIso8601String() }}"></span> left), this is your only proof.</p>
                        <form method="POST" action="{{ route('guide.bookings.arrive', $booking) }}" class="js-geo max-w-sm space-y-2">
                            @csrf
                            <x-booking.location />
                            <button class="btn">📍 I've arrived</button>
                        </form>
                    </section>
                @else
                    <section class="card space-y-3 p-6">
                        <h2 class="panel-title">Upcoming tour</h2>
                        <p class="text-sm text-stone-600">Your guest has paid; the money is held until the tour has taken place. Check-in opens {{ config('booking.checkin_opens_before') / 60 }} minutes before the start.</p>
                        <x-booking.demo-start :booking="$booking" />
                    </section>
                    @if ($booking->starts_at->isFuture())
                        <section class="card space-y-3 p-6">
                            <h2 class="panel-title">Cannot make it?</h2>
                            <p class="text-sm text-stone-600">If you cancel, your guest gets a full refund and it is noted on your profile. After {{ config('booking.guide_cancellation_limit.count') }} cancellations in {{ config('booking.guide_cancellation_limit.days') }} days you get no new bookings for a while.</p>
                            <form method="POST" action="{{ route('guide.bookings.cancel', $booking) }}">
                                @csrf
                                <button class="btn btn-danger">Cancel this booking</button>
                            </form>
                        </section>
                    @endif
                @endif
            @endif

            @if ($booking->status === BookingStatus::InProgress)
                @if ($booking->problem_flag)
                    <section class="card border-rose-300 bg-rose-50 p-6">
                        <h2 class="panel-title text-rose-900">⚠ Your guest reported: {{ $booking->problem_flag->label() }}</h2>
                        <p class="text-sm text-rose-900">Please find your guest and sort it out. While this report is open you are not paid automatically.</p>
                    </section>
                @endif
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">No check-out code possible?</h2>
                    <p class="text-sm text-stone-600">You can end the tour yourself. Your guest is asked whether everything was fine and has longer to answer.</p>
                    <form method="POST" action="{{ route('guide.bookings.end', $booking) }}" class="js-geo max-w-sm space-y-2">
                        @csrf
                        <x-booking.location />
                        <button class="btn">End tour</button>
                    </form>
                </section>
            @endif

            @if ($booking->status === BookingStatus::Finished)
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">Tour finished</h2>
                    <p class="text-sm text-stone-600">You are paid <span class="font-bold">{{ Money::format($booking->price_cents) }}</span> in <span class="font-bold" data-countdown="{{ $booking->complaint_deadline->toIso8601String() }}"></span>, unless your guest reports a problem before then.</p>
                </section>
            @endif

            @if ($booking->status === BookingStatus::NotStarted)
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">Your guest did not check in</h2>
                    <p class="text-sm text-stone-600">You confirmed being at the meeting point. You are paid in <span class="font-bold" data-countdown="{{ $booking->objection_deadline->toIso8601String() }}"></span> unless your guest objects.</p>
                </section>
            @endif

            @if ($booking->status === BookingStatus::Dispute && $dispute)
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">Dispute: {{ $dispute->reason->label() }}</h2>
                    @if ($dispute->description)
                        <p class="rounded-xl bg-stone-100 p-3 text-sm">“{{ $dispute->description }}”</p>
                    @endif
                    <p class="text-sm text-stone-600">The payout is locked until this is decided.</p>
                    @if ($dispute->needs_admin)
                        <p class="text-sm text-stone-600">Our team decides this one, by {{ $dispute->adminDeadline()->format('j M, H:i') }} at the latest.</p>
                    @else
                        <form method="POST" action="{{ route('guide.bookings.offer', $booking) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div>
                                <label class="label" for="percent">Settle it yourself: offer a refund @if ($dispute->offer_percent) <span class="font-normal text-stone-500">(current offer: {{ $dispute->offer_percent }}%)</span> @endif</label>
                                <select class="input" id="percent" name="percent">
                                    @foreach ([10, 25, 50, 75, 100] as $percent)
                                        <option value="{{ $percent }}" @selected($dispute->offer_percent === $percent)>{{ $percent }}% back to the guest</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-primary">Send offer</button>
                        </form>
                        <p class="text-sm text-stone-600">If you two do not agree by {{ $dispute->agreementDeadline()->format('j M, H:i') }}, our team decides.</p>
                    @endif
                </section>
            @endif

            @if ($booking->status->isFinal())
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">{{ $booking->status->label() }}</h2>
                    <p class="text-sm text-stone-600">{{ $booking->status->moneyNote() }} You received <span class="font-bold">{{ Money::format($booking->payment?->transferred_cents ?? 0) }}</span>.</p>
                    @if ($dispute?->decision_note)
                        <p class="rounded-xl bg-stone-100 p-3 text-sm">Decision: “{{ $dispute->decision_note }}”</p>
                    @endif
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <x-booking.money :booking="$booking" for="guide" />
            <x-booking.timeline :booking="$booking" />
        </aside>
    </div>
</x-layout>
