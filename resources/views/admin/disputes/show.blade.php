@use('App\Support\Money')
<x-layout title="Dispute">
    @php $guide = $booking->tour->guide; @endphp
    <a class="text-sm font-semibold text-sun underline" href="{{ route('admin.disputes.index') }}">← All disputes</a>

    <div data-live data-status-url="{{ route('bookings.status', $booking) }}" data-version="{{ $booking->version() }}"
        class="mt-2 grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">

        <div class="space-y-4">
            <section class="card space-y-3 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h1 class="text-3xl font-extrabold tracking-tight">{{ $dispute->reason->label() }}</h1>
                    <x-booking.status :status="$booking->status" class="text-sm" />
                </div>
                <p class="text-mist">{{ $booking->tour->title }} · {{ $booking->starts_at->format('j M Y, H:i') }}–{{ $booking->ends_at->format('H:i') }} · {{ $booking->party()->label() }} · opened by the {{ $dispute->opened_by }} {{ $dispute->created_at->diffForHumans() }}</p>
                @if ($dispute->description)
                    <p class="rounded-xl bg-raised p-3 text-sm">“{{ $dispute->description }}”</p>
                @endif
                @if ($dispute->offer_percent)
                    <p class="text-sm">The guide offered to refund <span class="font-bold">{{ $dispute->offer_percent }}%</span>; the tourist has not accepted.</p>
                @endif
            </section>

            {{-- Facts side by side --}}
            <section class="grid gap-4 md:grid-cols-2">
                @foreach ([['Tourist', $booking->tourist, $touristHistory], ['Guide', $guide, $guideHistory]] as [$role, $person, $history])
                    <div class="card p-5">
                        <p class="text-sm font-semibold text-mist">{{ $role }}</p>
                        <p class="text-lg font-bold">{{ $person->name }}</p>
                        <p class="text-sm text-mist">{{ $person->email }} · member since {{ $person->created_at->format('M Y') }}</p>
                        <dl class="mt-3 space-y-1 text-sm">
                            <div class="flex justify-between"><dt>Proved being at the meeting point</dt><dd class="font-semibold">{{ $booking->hasValidArrival($person->id) ? 'yes' : 'no' }}</dd></div>
                            @foreach ($history as $label => $count)
                                <div class="flex justify-between"><dt>{{ $label }} (all time)</dt><dd class="font-semibold">{{ $count }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </section>

            <section class="card p-5 text-sm">
                <h2 class="panel-title">Key facts</h2>
                <dl class="mt-2 grid gap-x-8 gap-y-1 md:grid-cols-2">
                    <div class="flex justify-between"><dt>Tour started by guide</dt><dd class="font-semibold">{{ $booking->checked_in_at?->format('H:i:s') ?? 'no' }}</dd></div>
                    <div class="flex justify-between"><dt>Tour closed</dt><dd class="font-semibold">{{ $booking->closed_at ? $booking->closed_at->format('H:i:s').' ('.['qr' => 'joint check-out', 'guide' => 'guide button', 'auto' => 'automatically'][$booking->closed_by].')' : 'no' }}</dd></div>
                    <div class="flex justify-between"><dt>Booked</dt><dd class="font-semibold">{{ $booking->party()->label() }}</dd></div>
                    <div class="flex justify-between"><dt>Came (counted by the guide)</dt><dd class="font-semibold">{{ $booking->hasAttendance() ? \App\Support\Party::describe($booking->attended_adults, $booking->attended_children) : '–' }}</dd></div>
                    <div class="flex justify-between"><dt>Planned length</dt><dd class="font-semibold">{{ $booking->tour->durationLabel() }}</dd></div>
                    <div class="flex justify-between"><dt>Actual length</dt><dd class="font-semibold">{{ $booking->checked_in_at && $booking->closed_at ? $booking->checked_in_at->diffForHumans($booking->closed_at, true) : '–' }}</dd></div>
                    <div class="flex justify-between"><dt>Problem reported during the tour</dt><dd class="font-semibold">{{ $booking->problem_flag?->label() ?? 'no' }}</dd></div>
                </dl>
            </section>

            @if ($dispute->isOpen())
                <section class="card space-y-4 p-6">
                    <h2 class="panel-title">Decision</h2>
                    <p class="text-sm text-mist">Rules of thumb: a joint check-out disproves “the guide left me”. A report made during the tour weighs more than one made afterwards. When it cannot be decided, the guide is paid.</p>
                    <form method="POST" action="{{ route('admin.disputes.decide', $dispute) }}" class="space-y-4">
                        @csrf
                        <div class="grid gap-3 md:grid-cols-3">
                            <label class="card flex cursor-pointer items-start gap-2 p-4 text-sm has-checked:border-sun has-checked:bg-sun/10">
                                <input class="check mt-0.5" type="radio" name="decision" value="paid_out" required @checked(old('decision') === 'paid_out')>
                                <span><span class="font-bold">Charge the tourist, pay the guide</span><br>Tourist charged {{ Money::format($booking->price_cents) }}, guide gets {{ Money::format($booking->price_cents - $booking->attendedFeeCents()) }}</span>
                            </label>
                            <label class="card flex cursor-pointer items-start gap-2 p-4 text-sm has-checked:border-sun has-checked:bg-sun/10">
                                <input class="check mt-0.5" type="radio" name="decision" value="partial" @checked(old('decision') === 'partial')>
                                <span><span class="font-bold">Split</span><br>
                                    <input class="input mt-1 w-24" type="number" name="refund_percent" min="1" max="99" value="{{ old('refund_percent', $dispute->offer_percent ?? 50) }}" aria-label="Percent of the price that is not charged"> % of the price is not charged</span>
                            </label>
                            <label class="card flex cursor-pointer items-start gap-2 p-4 text-sm has-checked:border-sun has-checked:bg-sun/10">
                                <input class="check mt-0.5" type="radio" name="decision" value="refunded" @checked(old('decision') === 'refunded')>
                                <span><span class="font-bold">Do not charge the tourist</span><br>Tourist charged €0, guide gets €0</span>
                            </label>
                        </div>
                        <div>
                            <label class="label" for="note">Reason (both sides will see this)</label>
                            <textarea class="input" id="note" name="note" rows="2" maxlength="1000" required>{{ old('note') }}</textarea>
                        </div>
                        <button class="btn btn-primary">Decide and move the money</button>
                    </form>
                </section>
            @else
                <section class="card space-y-2 p-6">
                    <h2 class="panel-title">Closed: {{ Str::of($dispute->resolution)->replace('_', ' ') }} ({{ $dispute->refund_percent }}% back to the tourist)</h2>
                    <p class="text-sm text-mist">{{ $dispute->resolved_at->format('j M Y, H:i') }}{{ $dispute->decider ? ' · by '.$dispute->decider->name : '' }}</p>
                    @if ($dispute->decision_note) <p class="rounded-xl bg-raised p-3 text-sm">“{{ $dispute->decision_note }}”</p> @endif
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <x-booking.money :booking="$booking" for="admin" />
            <x-booking.timeline :booking="$booking" for="admin" />
            <section class="card p-5">
                <h2 class="panel-title">Private chat of the two</h2>
                <ol class="mt-3 space-y-2 text-sm">
                    @forelse ($chat as $message)
                        <li><span class="font-semibold">{{ $message->sender->name }}</span> <span class="text-mist">· {{ $message->created_at->format('j M, H:i') }}</span><br><span class="whitespace-pre-line text-paper/85">{{ $message->body }}</span></li>
                    @empty
                        <li class="text-mist">They did not write to each other.</li>
                    @endforelse
                </ol>
            </section>
        </aside>
    </div>
</x-layout>
