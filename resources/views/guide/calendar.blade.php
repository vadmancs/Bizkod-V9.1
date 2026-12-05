@use('App\Support\Money')
@use('App\Support\Party')
<x-layout title="Calendar">
    @php
        $first = $month->copy()->startOfMonth()->startOfWeek();
        $last = $month->copy()->endOfMonth()->endOfWeek();
        $link = fn ($date) => route('guide.calendar', ['day' => $date->toDateString(), 'month' => $month->format('Y-m')]);
        $distance = fn (int $metres) => $metres >= 1000 ? number_format($metres / 1000, 1).' km' : $metres.' m';
        $booked = $runs->where('state', '!=', 'empty');
    @endphp

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">My calendar</h1>
            <p class="text-mist">All bookings at a glance. Pick a day to see where to be, when, and for how long.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="btn btn-primary" href="{{ route('guide.calendar.print', ['day' => $day->toDateString()]) }}" target="_blank" rel="noopener">🖨 Print this day</a>
            <a class="btn" href="{{ route('guide.bookings.index') }}">All bookings as a list</a>
        </div>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[26rem_minmax(0,1fr)]">
        {{-- ───────── Month ───────── --}}
        <div class="space-y-4">
            <section class="card p-4">
                <div class="mb-3 flex items-center justify-between">
                    <a class="btn" href="{{ route('guide.calendar', ['month' => $month->copy()->subMonth()->format('Y-m'), 'day' => $month->copy()->subMonth()->toDateString()]) }}" aria-label="Previous month">←</a>
                    <h2 class="panel-title">{{ $month->format('F Y') }}</h2>
                    <a class="btn" href="{{ route('guide.calendar', ['month' => $month->copy()->addMonth()->format('Y-m'), 'day' => $month->copy()->addMonth()->toDateString()]) }}" aria-label="Next month">→</a>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-mist">
                    @foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $name) <span>{{ $name }}</span> @endforeach
                </div>
                <div class="mt-1 grid grid-cols-7 gap-1">
                    @for ($date = $first->copy(); $date->lte($last); $date->addDay())
                        @php
                            $info = $days[$date->toDateString()] ?? null;
                            $off = $offDates->has($date->toDateString()) || ! isset($hours[$date->dayOfWeekIso]);
                        @endphp
                        <a href="{{ $link($date) }}" @class([
                            'cal-day',
                            'cal-day-selected' => $date->isSameDay($day),
                            'cal-day-today' => $date->isToday(),
                            'cal-day-other' => ! $date->isSameMonth($month),
                            'cal-day-off' => $off && ! $info,
                        ]) @if ($date->isSameDay($day)) aria-current="date" @endif
                            aria-label="{{ $date->format('j F') }}{{ $info && $info['runs'] ? ': '.$info['runs'].' tours, '.$info['guests'].' guests' : '' }}">
                            <span>{{ $date->day }}</span>
                            @if ($info && $info['runs'] > 0)
                                <span class="cal-badge">{{ $info['runs'] }} · {{ $info['guests'] }}</span>
                            @elseif ($info && ($info['open'] ?? 0) > 0)
                                <span class="cal-badge cal-badge-open">open</span>
                            @endif
                        </a>
                    @endfor
                </div>
                <p class="mt-3 text-xs text-mist"><span class="font-semibold">2 · 5</span> = 2 tours, 5 guests · <span class="font-semibold">open</span> = a group date nobody booked yet · grey = you do not work.</p>
                <a class="mt-2 inline-block text-sm link" href="{{ route('guide.calendar') }}">Go to today</a>
            </section>

            <details class="card p-4" @if ($hours->isEmpty() || $errors->has('days.*')) open @endif>
                <summary class="panel-title cursor-pointer">My working hours</summary>
                <p class="my-2 text-sm text-mist">Travellers can only book private tours inside these hours. @if ($hours->isEmpty()) <span class="font-semibold text-rose-300">You have no hours yet, so private tours cannot be booked.</span> @endif</p>
                <x-week-hours :hours="$hours" :action="route('guide.calendar.hours')" />
                <form method="POST" action="{{ route('guide.calendar.days-off.store') }}" class="mt-4 flex flex-wrap items-end gap-2 border-t border-line pt-3">
                    @csrf
                    <div><label class="label" for="day-off">Add a day off</label><input class="input" id="day-off" type="date" name="day" min="{{ today()->toDateString() }}" value="{{ $day->isFuture() ? $day->toDateString() : '' }}" required></div>
                    <button class="btn">Add</button>
                </form>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($daysOff as $off)
                        <li class="flex items-center gap-3"><span class="font-semibold">{{ $off->day->format('D j F Y') }}</span>
                            <form method="POST" action="{{ route('guide.calendar.days-off.destroy', $off->id) }}">@csrf @method('DELETE') <button class="font-semibold text-rose-300 underline">Remove</button></form></li>
                    @endforeach
                </ul>
            </details>
        </div>

        {{-- ───────── The chosen day ───────── --}}
        <div class="space-y-4">
            <section class="card p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-extrabold tracking-tight">{{ $day->isToday() ? 'Today · ' : ($day->isTomorrow() ? 'Tomorrow · ' : '') }}{{ $day->format('l j F Y') }}</h2>
                    <div class="flex gap-2">
                        <a class="btn" href="{{ $link($day->copy()->subDay()) }}">← Day before</a>
                        <a class="btn" href="{{ $link($day->copy()->addDay()) }}">Next day →</a>
                    </div>
                </div>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-4">
                    <div><dt class="text-mist">Tours</dt><dd class="text-lg font-bold">{{ $booked->count() }}</dd></div>
                    <div><dt class="text-mist">Guests</dt><dd class="text-lg font-bold">{{ $booked->sum('adults') + $booked->sum('children') }} @if ($booked->sum('babies')) <span class="text-sm font-normal text-mist">+ {{ $booked->sum('babies') }} {{ Str::plural('baby', $booked->sum('babies')) }}</span> @endif</dd></div>
                    <div><dt class="text-mist">Working time</dt><dd class="text-lg font-bold">{{ $booked->isEmpty() ? '–' : $booked->first()['starts_at']->format('H:i').' – '.$booked->max('ends_at')->format('H:i') }}</dd></div>
                    <div><dt class="text-mist">Your earnings</dt><dd class="text-lg font-bold">{{ Money::format($booked->sum('payout_cents')) }}</dd></div>
                </dl>
                @if ($next)
                    <p class="mt-3 rounded-xl bg-sun/10 p-3 text-sm text-sun">
                        <span class="font-bold">{{ $next['state'] === 'now' ? 'Happening now:' : 'Next:' }}</span>
                        {{ $next['tour']->title }} · {{ $next['starts_at']->format('H:i') }} at {{ $next['meeting']['name'] }}
                        @if ($next['state'] === 'upcoming') (in <span data-countdown="{{ $next['starts_at']->toIso8601String() }}"></span>) @endif
                    </p>
                @endif
            </section>

            @if ($runs->isEmpty())
                <section class="card p-6 text-mist">Nothing planned on this day.</section>
            @else
                @if ($markers->isNotEmpty())
                    <div id="map" class="card h-64 overflow-hidden" data-markers="{{ json_encode($markers) }}" role="application" aria-label="Map of the day's stops"></div>
                @endif
            @endif

            @foreach ($runs as $run)
                @php $tour = $run['tour']; @endphp
                <section @class(['card space-y-4 p-5', 'border-sun' => $run['state'] === 'now', 'opacity-70' => $run['state'] === 'done'])>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-mist">{{ $run['starts_at']->format('H:i') }} – {{ $run['ends_at']->format('H:i') }} · {{ $tour->durationLabel() }} · {{ $tour->type->label() }} · {{ $tour->city->name }}</p>
                            <h3 class="text-lg font-bold">{{ $tour->title }}</h3>
                        </div>
                        @if ($run['state'] === 'now') <span class="chip chip-good">happening now</span>
                        @elseif ($run['state'] === 'done') <span class="chip">done</span>
                        @elseif ($run['state'] === 'empty') <span class="chip chip-wait">no bookings yet</span>
                        @else <span class="chip chip-wait">upcoming</span> @endif
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        {{-- Where to be, when, how long --}}
                        <div>
                            <p class="mb-2 text-sm font-semibold text-mist">Route</p>
                            <ol class="space-y-0 text-sm">
                                <li class="agenda-step">
                                    <span class="agenda-time">{{ $run['starts_at']->copy()->subMinutes(config('booking.checkin_opens_before') / 60)->format('H:i') }}</span>
                                    <span><span class="font-semibold">Be at the meeting point: {{ $run['meeting']['name'] }}</span><br><span class="text-mist">“I've arrived” opens {{ config('booking.checkin_opens_before') / 60 }} minutes before the start.</span></span>
                                </li>
                                @forelse ($run['stops'] as $n => $stop)
                                    <li class="agenda-step">
                                        <span class="agenda-time">{{ $stop['arrive']->format('H:i') }}</span>
                                        <span><span class="font-semibold">{{ $n + 1 }}. {{ $stop['name'] }}</span><br>
                                            <span class="text-mist">about {{ $stop['minutes'] }} min here{{ $stop['planned'] ? '' : ' (estimate)' }} · leave at {{ $stop['leave']->format('H:i') }}</span></span>
                                    </li>
                                    @if ($stop['walk_metres'] !== null)
                                        <li class="agenda-walk">🚶 {{ $distance($stop['walk_metres']) }} · about {{ $stop['walk_minutes'] }} min to the next stop</li>
                                    @endif
                                @empty
                                    <li class="agenda-walk">This tour has no stops yet. <a class="link" href="{{ route('guide.tours.edit', $tour) }}">Add stops</a> to get a timed route.</li>
                                @endforelse
                                <li class="agenda-step">
                                    <span class="agenda-time">{{ $run['ends_at']->format('H:i') }}</span>
                                    <span class="font-semibold">Planned end</span>
                                </li>
                            </ol>
                            @if ($run['stops']->isNotEmpty() && $run['stops']->last()['leave']->gt($run['ends_at']->copy()->addMinutes(5)))
                                <p class="mt-2 rounded-xl bg-amber-400/10 p-2 text-xs text-amber-200">The planned times add up to more than the tour's length. Check the minutes per stop.</p>
                            @endif
                        </div>

                        {{-- Who comes --}}
                        <div>
                            <p class="mb-2 text-sm font-semibold text-mist">Guests: {{ $run['bookings']->isEmpty() ? 'none yet' : Party::describe($run['adults'], $run['children'], $run['babies']) }}
                                @if ($run['slot']) <span class="font-normal">· {{ $run['slot']->booked }} of {{ $run['slot']->capacity }} places taken</span> @endif</p>
                            <ul class="space-y-2 text-sm">
                                @foreach ($run['bookings'] as $booking)
                                    <li class="rounded-xl border border-line p-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span><span class="font-semibold">{{ $booking->tourist->name }}</span> · {{ $booking->party()->label() }}</span>
                                            <x-booking.status :status="$booking->status" />
                                        </div>
                                        @if ($booking->note) <p class="mt-1 text-mist">“{{ $booking->note }}”</p> @endif
                                        <p class="mt-1 flex flex-wrap items-center justify-between gap-2 text-mist">
                                            <span>{{ $booking->tourist->email }}</span>
                                            <span class="flex items-center gap-3">
                                                <form method="POST" action="{{ route('chats.booking', $booking) }}">@csrf <button class="link cursor-pointer">Chat</button></form>
                                                <a class="link" href="{{ route('guide.bookings.show', $booking) }}">Open booking →</a>
                                            </span>
                                        </p>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($run['slot'] && $run['bookings']->isNotEmpty())
                                <form method="POST" action="{{ route('chats.group', $run['bookings']->first()) }}" class="mt-2">@csrf <button class="btn">👥 Group chat of this date</button></form>
                            @endif
                            @if ($run['bookings']->isNotEmpty())
                                <p class="mt-2 text-sm text-mist">You earn <span class="font-bold">{{ Money::format($run['payout_cents']) }}</span> for this tour.</p>
                            @endif
                        </div>
                    </div>

                    @isset($run['then'])
                        <p @class(['rounded-xl p-3 text-sm', $run['then']['tight'] ? 'bg-rose-500/10 text-rose-300' : 'bg-raised text-paper/85'])>
                            <span class="font-bold">Where to go next:</span> {{ $run['then']['meeting'] }} for “{{ $run['then']['title'] }}” at {{ $run['then']['starts_at']->format('H:i') }}.
                            It is {{ $distance($run['then']['metres']) }} away (about {{ $run['then']['walk_minutes'] }} min on foot) and you have {{ max(0, $run['then']['gap_minutes']) }} min between the two tours.
                            @if ($run['then']['tight']) <span class="font-bold">That is tight – plan transport or leave early.</span> @endif
                        </p>
                    @endisset
                </section>
            @endforeach
        </div>
    </div>
</x-layout>
