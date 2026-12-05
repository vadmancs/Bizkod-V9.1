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
                        <a class="text-sm font-semibold text-sun underline" href="{{ route('guide.bookings.index') }}">← Bookings</a>
                        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ $booking->tour->title }}</h1>
                    </div>
                    <x-booking.status :status="$booking->status" class="text-sm" />
                </div>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                    <div><dt class="font-semibold text-mist">When</dt><dd class="text-base">{{ $booking->starts_at->format('l j F Y') }}<br>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</dd></div>
                    <div><dt class="font-semibold text-mist">Meeting point</dt><dd class="text-base">{{ $booking->meeting_name }}, {{ $booking->tour->city->name }}</dd></div>
                    <div><dt class="font-semibold text-mist">People</dt><dd class="text-base">{{ $booking->party()->label() }}</dd></div>
                    <div><dt class="font-semibold text-mist">Your guest</dt><dd class="text-base">{{ $booking->tourist->name }}<br><span class="text-sm">{{ $booking->tourist->email }}</span></dd></div>
                </dl>
                @if ($booking->note)
                    <p class="mt-4 rounded-xl bg-raised p-3 text-sm text-paper/85">Message from your guest: “{{ $booking->note }}”</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                    <form method="POST" action="{{ route('chats.booking', $booking) }}">@csrf <button class="btn">💬 Chat with your guest</button></form>
                    @if ($booking->tour_slot_id && $booking->status !== BookingStatus::Cancelled)
                        <form method="POST" action="{{ route('chats.group', $booking) }}">@csrf <button class="btn">👥 Group chat of this date</button></form>
                    @endif
                </div>
            </section>

            {{-- During the tour: the rotating check-out code. --}}
            @if ($showCode)
                <section class="card p-6">
                    <h2 class="panel-title">Finish the tour: show this to your guest</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-6" data-code-url="{{ route('guide.bookings.code', $booking) }}" data-qr-url="{{ route('guide.bookings.qr', $booking) }}">
                        <img class="size-44 rounded-xl border border-line bg-panel p-1" alt="QR code for your guest to scan" src="{{ route('guide.bookings.qr', $booking) }}" data-qr>
                        <div>
                            <p class="font-mono text-5xl font-black tracking-[0.2em] text-sun" data-code>······</p>
                            <p class="mt-1 text-sm text-mist">New code in <span data-code-seconds>–</span> s. A screenshot is useless a moment later.</p>
                            <p class="mt-2 max-w-md text-sm text-mist">
                                Checking out together is the strongest proof – and you are paid after {{ config('booking.complaint_window.qr') >= 3600 ? (config('booking.complaint_window.qr') / 3600).' hours' : config('booking.complaint_window.qr').' seconds' }} instead of {{ config('booking.complaint_window.button') >= 3600 ? (config('booking.complaint_window.button') / 3600).' hours' : config('booking.complaint_window.button').' seconds' }}.
                            </p>
                        </div>
                    </div>
                </section>
            @endif

            @if ($booking->status === BookingStatus::Booked)
                @if ($booking->isCheckinOpen())
                    @php
                        $arrivedCount = $guests->where('arrived', true)->count();
                        $everybodyHere = $arrivedCount === $guests->count();
                        $canForce = now()->greaterThanOrEqualTo($booking->forceStartAt());
                    @endphp
                    <section class="card space-y-5 p-6">
                        <h2 class="panel-title">Meet your {{ Str::plural('guest', $guests->count()) }}</h2>
                        <p class="text-sm text-mist">Everybody presses “I've arrived” at the meeting point, then you start the tour. The meeting is open until
                            <span class="font-semibold">{{ $booking->checkinClosesAt()->format('H:i:s') }}</span> (<span data-countdown="{{ $booking->checkinClosesAt()->toIso8601String() }}"></span> left).</p>

                        <div class="grid gap-5 xl:grid-cols-2">
                            <div class="flex gap-3">
                                <span class="step-number">1</span>
                                <form method="POST" action="{{ route('guide.bookings.arrive', $booking) }}" class="js-geo flex-1 space-y-2">
                                    @csrf
                                    <p class="font-semibold">Tell us you are at the meeting point @if ($hasArrived) <span class="chip chip-good">✔ confirmed</span> @endif</p>
                                    <p class="text-sm text-mist">Whoever receives the money has to prove they were there. We save the time and one GPS point (within {{ config('booking.arrival_radius_m') }} m).</p>
                                    <x-booking.location />
                                    <button @class(['btn', 'btn-primary' => ! $hasArrived])>📍 I've arrived</button>
                                </form>
                            </div>

                            <div class="flex gap-3">
                                <span class="step-number">2</span>
                                <div class="flex-1 space-y-3">
                                    <p class="font-semibold">Start the tour <span class="font-normal text-mist">– {{ $arrivedCount }} of {{ $guests->count() }} {{ Str::plural('booking', $guests->count()) }} arrived</span></p>
                                    @if (! $hasArrived)
                                        <p class="text-sm text-mist">Press “I've arrived” first.</p>
                                    @endif

                                    {{-- One form: the head count is sent together with the start button. --}}
                                    <form method="POST" action="{{ route('guide.bookings.start', $booking) }}" class="space-y-3">
                                        @csrf
                                        <ul class="space-y-2 text-sm">
                                            @foreach ($guests as $guest)
                                                @php $g = $guest['booking']; @endphp
                                                <li class="rounded-xl border border-line p-3">
                                                    <p>
                                                        @if ($guest['arrived']) <span class="chip chip-good">✔ here</span> @else <span class="chip chip-wait">not yet</span> @endif
                                                        <span class="font-semibold">{{ $g->tourist->name }}</span> · booked {{ $g->party()->label() }}
                                                    </p>
                                                    @if ($guest['arrived'] && $hasArrived)
                                                        <div class="mt-2 flex flex-wrap items-end gap-3">
                                                            <label class="text-xs font-semibold text-mist">Adults who came
                                                                <input class="input mt-1 w-24" type="number" name="attended[{{ $g->id }}][adults]" min="0" max="{{ $g->adults }}" value="{{ old("attended.{$g->id}.adults", $g->adults) }}" required>
                                                            </label>
                                                            <label class="text-xs font-semibold text-mist">Children who came
                                                                <input class="input mt-1 w-24" type="number" name="attended[{{ $g->id }}][children]" min="0" max="{{ $g->children }}" value="{{ old("attended.{$g->id}.children", $g->children) }}" required @readonly($g->children === 0)>
                                                            </label>
                                                        </div>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>

                                        @if ($hasArrived && $arrivedCount > 0)
                                            <p class="text-sm text-mist">Count who really came. Your guest pays for everybody who was booked, but you pay our {{ config('booking.platform_fee_rate') * 100 }}% fee only for the people who came.</p>
                                        @endif

                                        @if (! $hasArrived)
                                        @elseif ($everybodyHere)
                                            <button class="btn btn-primary">▶ Start the tour</button>
                                        @elseif ($arrivedCount === 0)
                                            <p class="text-sm text-mist">Nobody has arrived yet. If no guest confirms by {{ $booking->checkinClosesAt()->format('H:i:s') }}, the tour counts as not started. Your guest is then charged and you are paid without a fee, unless the guest objects.</p>
                                        @elseif ($canForce)
                                            <input type="hidden" name="force" value="1">
                                            <p class="text-sm text-mist">Not everybody is here. You can start now with the guests who arrived. A missing guest's booking is marked “did not start”.</p>
                                            <button class="btn btn-danger">▶ Start without the missing guests</button>
                                        @else
                                            <p class="text-sm text-mist">Not everybody is here. You can start without the missing guests in
                                                <span class="font-bold" data-countdown="{{ $booking->forceStartAt()->toIso8601String() }}" data-reload></span>.</p>
                                        @endif
                                    </form>
                                </div>
                            </div>
                        </div>
                    </section>
                @else
                    <section class="card space-y-3 p-6">
                        <h2 class="panel-title">Upcoming tour</h2>
                        <p class="text-sm text-mist">The price is reserved on your guest's card. It is charged when the tour is done, and then you are paid. The “I've arrived” button appears {{ config('booking.checkin_opens_before') / 60 }} minutes before the start.</p>
                        <x-booking.demo-start :booking="$booking" />
                    </section>
                    @if ($booking->starts_at->isFuture())
                        <section class="card space-y-3 p-6">
                            <h2 class="panel-title">Cannot make it?</h2>
                            <p class="text-sm text-mist">If you cancel, your guest is not charged and it is noted on your profile. After {{ config('booking.guide_cancellation_limit.count') }} cancellations in {{ config('booking.guide_cancellation_limit.days') }} days you get no new bookings for a while.</p>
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
                    <section class="card border-rose-400/40 bg-rose-500/10 p-6">
                        <h2 class="panel-title text-rose-300">⚠ Your guest reported: {{ $booking->problem_flag->label() }}</h2>
                        <p class="text-sm text-rose-300">Please find your guest and sort it out. While this report is open you are not paid automatically.</p>
                    </section>
                @endif
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">No check-out code possible?</h2>
                    <p class="text-sm text-mist">You can end the tour yourself. Your guest is asked whether everything was fine and has longer to answer.</p>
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
                    <p class="text-sm text-mist">You are paid <span class="font-bold">{{ Money::format($booking->expectedPayoutCents()) }}</span> in <span class="font-bold" data-countdown="{{ $booking->complaint_deadline->toIso8601String() }}"></span>, unless your guest reports a problem before then.</p>
                </section>
            @endif

            @if ($booking->status === BookingStatus::NotStarted)
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">Your guest did not arrive</h2>
                    <p class="text-sm text-mist">You confirmed being at the meeting point. Your guest is charged and you are paid <span class="font-bold">{{ Money::format($booking->expectedPayoutCents()) }}</span> (no fee, because nobody came) in <span class="font-bold" data-countdown="{{ $booking->objection_deadline->toIso8601String() }}"></span> unless your guest objects.</p>
                </section>
            @endif

            @if ($booking->status === BookingStatus::Dispute && $dispute)
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">Dispute: {{ $dispute->reason->label() }}</h2>
                    @if ($dispute->description)
                        <p class="rounded-xl bg-raised p-3 text-sm">“{{ $dispute->description }}”</p>
                    @endif
                    <p class="text-sm text-mist">Nothing is charged or paid until this is decided.</p>
                    @if ($dispute->needs_admin)
                        <p class="text-sm text-mist">Our team decides this one, by {{ $dispute->adminDeadline()->format('j M, H:i') }} at the latest.</p>
                    @else
                        <form method="POST" action="{{ route('guide.bookings.offer', $booking) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div>
                                <label class="label" for="percent">Settle it yourself: offer a lower price @if ($dispute->offer_percent) <span class="font-normal text-mist">(current offer: {{ $dispute->offer_percent }}%)</span> @endif</label>
                                <select class="input" id="percent" name="percent">
                                    @foreach ([10, 25, 50, 75, 100] as $percent)
                                        <option value="{{ $percent }}" @selected($dispute->offer_percent === $percent)>{{ $percent }}% off for the guest</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-primary">Send offer</button>
                        </form>
                        <p class="text-sm text-mist">If you two do not agree by {{ $dispute->agreementDeadline()->format('j M, H:i') }}, our team decides.</p>
                    @endif
                </section>
            @endif

            @if ($booking->status->isFinal())
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">{{ $booking->status->label() }}</h2>
                    <p class="text-sm text-mist">{{ $booking->status->moneyNote() }} You received <span class="font-bold">{{ Money::format($booking->payment?->transferred_cents ?? 0) }}</span>.</p>
                    @if ($dispute?->decision_note)
                        <p class="rounded-xl bg-raised p-3 text-sm">Decision: “{{ $dispute->decision_note }}”</p>
                    @endif
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <x-booking.money :booking="$booking" for="guide" />
            <x-booking.timeline :booking="$booking" for="guide" />
        </aside>
    </div>
</x-layout>
