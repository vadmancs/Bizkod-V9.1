@use('App\Enums\BookingStatus')
@use('App\Support\Money')
<x-layout :title="$booking->tour->title">
    @php
        $guide = $booking->tour->guide;
        $dispute = $booking->dispute;
        $code = request('code'); // filled in when the check-out QR code was scanned
    @endphp

    {{-- trip.js asks the server every few seconds whether anything changed and reloads the page if so. --}}
    <div data-live data-status-url="{{ route('bookings.status', $booking) }}" data-version="{{ $booking->version() }}"
        class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">

        <div class="space-y-4">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <a class="text-sm font-semibold text-sun underline" href="{{ route('bookings.index') }}">← My trips</a>
                        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ $booking->tour->title }}</h1>
                    </div>
                    <x-booking.status :status="$booking->status" class="text-sm" />
                </div>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                    <div><dt class="font-semibold text-mist">When</dt><dd class="text-base">{{ $booking->starts_at->format('l j F Y') }}<br>{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</dd></div>
                    <div><dt class="font-semibold text-mist">Meeting point</dt><dd class="text-base">{{ $booking->meeting_name }}, {{ $booking->tour->city->name }}</dd></div>
                    <div><dt class="font-semibold text-mist">People</dt><dd class="text-base">{{ $booking->party()->label() }}</dd></div>
                    {{-- Contact details are shared because the booking is paid. --}}
                    <div><dt class="font-semibold text-mist">Your guide</dt><dd class="text-base"><a class="text-sun underline" href="{{ route('guides.show', $guide) }}">{{ $guide->name }}</a><br><span class="text-sm">{{ $guide->email }}</span></dd></div>
                </dl>
                <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                    <form method="POST" action="{{ route('chats.booking', $booking) }}">@csrf <button class="btn">💬 Chat with your guide</button></form>
                    @if ($booking->tour_slot_id && $booking->status !== BookingStatus::Cancelled)
                        <form method="POST" action="{{ route('chats.group', $booking) }}">@csrf <button class="btn">👥 Group chat of this date</button></form>
                    @endif
                </div>
            </section>

            {{-- ───────── BOOKED: before the tour ───────── --}}
            @if ($booking->status === BookingStatus::Booked)
                @if ($booking->isCheckinOpen())
                    <section class="card space-y-5 p-6">
                        <h2 class="panel-title">Meet your guide</h2>
                        <p class="text-sm text-mist">Press the button when you are at the meeting point. When everybody is there, the guide starts the tour – you do not have to do anything else.
                            The meeting is open until <span class="font-semibold">{{ $booking->checkinClosesAt()->format('H:i:s') }}</span>
                            (<span data-countdown="{{ $booking->checkinClosesAt()->toIso8601String() }}"></span> left).</p>

                        <div class="grid gap-5 xl:grid-cols-2">
                            <div class="flex gap-3">
                                <span class="step-number">1</span>
                                <form method="POST" action="{{ route('trip.arrive', $booking) }}" class="js-geo flex-1 space-y-2">
                                    @csrf
                                    <p class="font-semibold">Tell us you are at the meeting point @if ($hasArrived) <span class="chip chip-good">✔ confirmed</span> @endif</p>
                                    <p class="text-sm text-mist">We save the time and one GPS point (you must be within {{ config('booking.arrival_radius_m') }} m). This is your proof that you were here.</p>
                                    <x-booking.location />
                                    <button @class(['btn', 'btn-primary' => ! $hasArrived])>📍 I've arrived</button>
                                </form>
                            </div>
                            <div class="flex gap-3">
                                <span class="step-number">2</span>
                                <div class="flex-1 space-y-2">
                                    <p class="font-semibold">The guide starts the tour</p>
                                    <ul class="space-y-1 text-sm">
                                        <li>@if ($hasArrived) <span class="chip chip-good">✔ here</span> @else <span class="chip chip-wait">not yet</span> @endif You</li>
                                        <li>@if ($guideArrived) <span class="chip chip-good">✔ here</span> @else <span class="chip chip-wait">not yet</span> @endif {{ $guide->name }} (guide)</li>
                                    </ul>
                                    <p class="text-sm text-mist">
                                        @if ($hasArrived && $guideArrived)
                                            You are both here. This page changes by itself when the guide starts the tour.
                                        @elseif ($hasArrived)
                                            Waiting for the guide. If the guide does not confirm being here in time, you are not charged.
                                        @else
                                            If you are late, the guide may start without you from {{ $booking->forceStartAt()->format('H:i:s') }}.
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('trip.cannot-find-guide', $booking) }}" class="border-t border-line pt-4">
                            @csrf
                            <p class="text-sm text-mist">The app says the guide is here, but you cannot see them?</p>
                            <button class="btn btn-danger mt-2">I cannot find the guide</button>
                        </form>
                    </section>
                @else
                    <section class="card space-y-3 p-6">
                        <h2 class="panel-title">You are booked</h2>
                        <p class="text-sm text-mist">On the day, open this page at the meeting point and press “I've arrived”. The button appears {{ config('booking.checkin_opens_before') / 60 }} minutes before the start.</p>
                        <x-booking.demo-start :booking="$booking" />
                    </section>
                    @if ($booking->starts_at->isFuture())
                        <section class="card space-y-3 p-6">
                            <h2 class="panel-title">Need to cancel?</h2>
                            <p class="text-sm text-mist">{{ $cancellation['rule'] }}</p>
                            <p class="text-sm">If you cancel now you are charged <span class="font-bold">{{ Money::format($cancellation['guide']) }}</span> of the reserved {{ Money::format($booking->price_cents) }}.</p>
                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                                @csrf
                                <button class="btn btn-danger">Cancel this booking</button>
                            </form>
                        </section>
                    @endif
                @endif
            @endif

            {{-- ───────── IN PROGRESS: during the tour ───────── --}}
            @if ($booking->status === BookingStatus::InProgress)
                <section class="card space-y-5 p-6">
                    <h2 class="panel-title">Your tour is running 🎉</h2>
                    <p class="text-sm text-mist">The guide counted <span class="font-semibold">{{ \App\Support\Party::describe($booking->attended_adults, $booking->attended_children) }}</span> from your booking at the start.</p>
                    <div class="grid gap-5 xl:grid-cols-2">
                        <form method="POST" action="{{ route('trip.check-out', $booking) }}" class="space-y-2">
                            @csrf
                            <label class="font-semibold" for="checkout-code">At the end: enter the guide's check-out code</label>
                            <p class="text-sm text-mist">This confirms you finished together.</p>
                            <input class="input max-w-48 text-center text-2xl tracking-[0.4em]" id="checkout-code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" value="{{ $code }}" required>
                            <button class="btn btn-primary">Check out</button>
                        </form>

                        <div class="space-y-2">
                            @if ($booking->problem_flag)
                                <p class="rounded-xl bg-rose-500/10 p-3 text-sm text-rose-300">You reported: <span class="font-semibold">{{ $booking->problem_flag->label() }}</span>. The guide has been told and will not be paid automatically.</p>
                                <form method="POST" action="{{ route('trip.problem.withdraw', $booking) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn">It is solved – withdraw my report</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('trip.problem', $booking) }}" class="js-geo space-y-2">
                                    @csrf
                                    <label class="font-semibold" for="reason">Something wrong?</label>
                                    <p class="text-sm text-mist">Report it now, not afterwards: a report made on the spot, with time and place, counts much more.</p>
                                    <select class="input" id="reason" name="reason" required>
                                        @foreach ($problemReasons as $reason)
                                            <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-booking.location />
                                    <button class="btn btn-danger">⚠ There is a problem</button>
                                </form>
                            @endif
                            <p class="text-sm text-mist">In danger? <a class="font-bold text-rose-300 underline" href="tel:112">Call 112</a></p>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ───────── FINISHED: complaint window ───────── --}}
            @if ($booking->status === BookingStatus::Finished)
                <section class="card space-y-5 p-6">
                    <h2 class="panel-title">The tour is over. Was everything fine?</h2>
                    <p class="text-sm text-mist">Your card is charged <span class="font-semibold">{{ Money::format($booking->price_cents) }}</span> and the guide is paid in <span class="font-bold" data-countdown="{{ $booking->complaint_deadline->toIso8601String() }}"></span>, unless you report a problem.</p>
                    <div class="grid gap-5 xl:grid-cols-2">
                        <form method="POST" action="{{ route('trip.confirm', $booking) }}" class="space-y-2">
                            @csrf
                            <p class="font-semibold">Yes, all good</p>
                            <p class="text-sm text-mist">Your guide gets paid sooner.</p>
                            <button class="btn btn-primary">👍 Everything was fine</button>
                        </form>
                        <form method="POST" action="{{ route('trip.complaint', $booking) }}" class="space-y-2">
                            @csrf
                            <label class="font-semibold" for="complaint-reason">There was a problem</label>
                            <select class="input" id="complaint-reason" name="reason" required>
                                @foreach ($complaintReasons as $reason)
                                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                @endforeach
                            </select>
                            <textarea class="input" name="description" rows="2" maxlength="1000" placeholder="What happened?"></textarea>
                            <button class="btn btn-danger">Send complaint</button>
                        </form>
                    </div>
                </section>
            @endif

            {{-- ───────── NOT STARTED ───────── --}}
            @if ($booking->status === BookingStatus::NotStarted)
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">The tour did not start</h2>
                    <p class="text-sm text-mist">The guide confirmed being at the meeting point, but you did not confirm arriving there in time. You will be charged and the guide paid in
                        <span class="font-bold" data-countdown="{{ $booking->objection_deadline->toIso8601String() }}"></span>.</p>
                    <form method="POST" action="{{ route('trip.object', $booking) }}">
                        @csrf
                        <button class="btn btn-danger">That is wrong – I was there</button>
                    </form>
                </section>
            @endif

            {{-- ───────── DISPUTE ───────── --}}
            @if ($booking->status === BookingStatus::Dispute && $dispute)
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">Dispute: {{ $dispute->reason->label() }}</h2>
                    <p class="text-sm text-mist">Nothing is charged and nobody is paid until this is decided.</p>
                    @if ($dispute->offer_percent)
                        <div class="rounded-xl bg-amber-400/10 p-4">
                            <p class="font-semibold text-amber-200">{{ $guide->name }} offers to take {{ $dispute->offer_percent }}% off the price – you would be charged {{ Money::format($booking->price_cents - (int) round($booking->price_cents * $dispute->offer_percent / 100)) }} instead of {{ Money::format($booking->price_cents) }}.</p>
                            <form method="POST" action="{{ route('trip.accept-offer', $booking) }}" class="mt-2">
                                @csrf
                                <button class="btn btn-primary">Accept and close the dispute</button>
                            </form>
                        </div>
                    @endif
                    <p class="text-sm text-mist">
                        @if ($dispute->needs_admin)
                            Our team decides this one, by {{ $dispute->adminDeadline()->format('j M, H:i') }} at the latest.
                        @else
                            You and the guide can agree until {{ $dispute->agreementDeadline()->format('j M, H:i') }}. If you do not, our team decides by {{ $dispute->adminDeadline()->format('j M, H:i') }}.
                        @endif
                    </p>
                </section>
            @endif

            {{-- ───────── CLOSED ───────── --}}
            @if ($booking->status->isFinal())
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">{{ $booking->status->label() }}</h2>
                    <p class="text-sm text-mist">{{ $booking->status->moneyNote() }}
                        You were charged <span class="font-bold">{{ Money::format($booking->payment?->captured_cents ?? 0) }}</span>.
                    </p>
                    @if ($dispute?->decision_note)
                        <p class="rounded-xl bg-raised p-3 text-sm">Decision: “{{ $dispute->decision_note }}”</p>
                    @endif
                </section>
            @endif

            {{-- ───────── After the tour: review ───────── --}}
            @if ($booking->review)
                <section class="card space-y-1 p-6">
                    <h2 class="panel-title">Your review</h2>
                    <p class="text-lg font-bold text-amber-400">{{ str_repeat('★', $booking->review->rating) }}<span class="text-mist/40">{{ str_repeat('★', 5 - $booking->review->rating) }}</span></p>
                    @if ($booking->review->comment) <p class="text-sm text-paper/85">“{{ $booking->review->comment }}”</p> @endif
                </section>
            @elseif ($booking->canBeReviewed())
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">How was your tour with {{ Str::before($guide->name, ' ') }}?</h2>
                    <form method="POST" action="{{ route('bookings.review', $booking) }}" class="space-y-3">
                        @csrf
                        <fieldset>
                            <legend class="label">Stars</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ([5, 4, 3, 2, 1] as $stars)
                                    <label class="cursor-pointer rounded-full border border-line px-3 py-1 text-sm font-semibold has-checked:border-amber-500 has-checked:bg-amber-400/10">
                                        <input class="sr-only" type="radio" name="rating" value="{{ $stars }}" required @checked(old('rating') == $stars)> {{ $stars }} ★
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <textarea class="input" name="comment" rows="2" maxlength="1000" placeholder="What should other travellers know? (optional)" aria-label="Your review">{{ old('comment') }}</textarea>
                        <button class="btn btn-primary">Publish review</button>
                    </form>
                </section>
            @endif

            {{-- ───────── Report the guide (from the start time on) ───────── --}}
            @if ($booking->report || $booking->canBeReported())
                <details class="card p-6">
                    <summary class="cursor-pointer text-sm font-semibold text-mist">Report this guide to our team</summary>
                    @if ($booking->report)
                        <p class="mt-3 text-sm text-mist">You reported this guide on {{ $booking->report->created_at->format('j M Y') }}. Our team is looking at it.</p>
                    @else
                        <form method="POST" action="{{ route('bookings.report', $booking) }}" class="mt-3 space-y-3">
                            @csrf
                            <p class="text-sm text-mist">This is for serious problems with the person, not for a refund – use “There is a problem” for that. A safety report hides the guide's tours until a person has looked at it.</p>
                            <select class="input" name="reason" required aria-label="Reason">
                                @foreach (\App\Models\GuideReport::REASONS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <textarea class="input" name="description" rows="3" minlength="10" maxlength="1000" placeholder="What happened?" required aria-label="What happened">{{ old('description') }}</textarea>
                            <button class="btn btn-danger">Send report</button>
                        </form>
                    @endif
                </details>
            @endif
        </div>

        <aside class="space-y-4">
            <x-booking.money :booking="$booking" />
            <x-booking.timeline :booking="$booking" />
        </aside>
    </div>
</x-layout>
