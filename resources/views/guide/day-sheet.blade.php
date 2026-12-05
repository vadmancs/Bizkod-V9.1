@use('App\Support\Money')
@use('App\Support\Party')
{{-- A light, printer-friendly page: the guide's day on paper. It does not use the dark site layout. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $day->format('D j M Y') }} · {{ $guide->name }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sheet">
    @php $distance = fn (int $metres) => $metres >= 1000 ? number_format($metres / 1000, 1).' km' : $metres.' m'; @endphp

    <div class="sheet-bar">
        <a href="{{ route('guide.calendar', ['day' => $day->toDateString()]) }}">← Back to the calendar</a>
        <button type="button" data-print>🖨 Print this page</button>
    </div>

    <header class="sheet-head">
        <div>
            <h1>{{ $day->format('l j F Y') }}</h1>
            <p>{{ $guide->name }} · {{ $runs->count() }} {{ Str::plural('tour', $runs->count()) }} · {{ $runs->sum('adults') + $runs->sum('children') }} guests @if ($runs->sum('babies')) + {{ $runs->sum('babies') }} {{ Str::plural('baby', $runs->sum('babies')) }} @endif
                @if ($runs->isNotEmpty()) · {{ $runs->first()['starts_at']->format('H:i') }} – {{ $runs->max('ends_at')->format('H:i') }} @endif</p>
        </div>
        <p class="sheet-brand">{{ config('app.name') }}<br><span>printed {{ now()->format('j M Y, H:i') }}</span></p>
    </header>

    @forelse ($runs as $run)
        @php $tour = $run['tour']; @endphp
        <section class="sheet-tour">
            <h2>{{ $run['starts_at']->format('H:i') }} – {{ $run['ends_at']->format('H:i') }} · {{ $tour->title }}</h2>
            <p class="sheet-meta">{{ $tour->type->label() }} · {{ $tour->city->name }} · {{ $tour->durationLabel() }} · meeting point: <strong>{{ $run['meeting']['name'] }}</strong> (be there at {{ $run['starts_at']->copy()->subMinutes(config('booking.checkin_opens_before') / 60)->format('H:i') }})</p>

            <div class="sheet-cols">
                <div>
                    <h3>Route</h3>
                    <table>
                        <thead><tr><th>Time</th><th>Stop</th><th>Stay</th><th>Then</th></tr></thead>
                        <tbody>
                            @forelse ($run['stops'] as $n => $stop)
                                <tr>
                                    <td>{{ $stop['arrive']->format('H:i') }}</td>
                                    <td>{{ $n + 1 }}. {{ $stop['name'] }}</td>
                                    <td>{{ $stop['minutes'] }} min{{ $stop['planned'] ? '' : ' *' }}</td>
                                    <td>{{ $stop['walk_metres'] !== null ? 'walk '.$distance($stop['walk_metres']).', '.$stop['walk_minutes'].' min' : 'end '.$run['ends_at']->format('H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">No stops set for this tour.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @if ($run['stops']->contains('planned', false)) <p class="sheet-note">* estimate: the tour time shared between the stops</p> @endif
                </div>
                <div>
                    <h3>Guests: {{ Party::describe($run['adults'], $run['children'], $run['babies']) }}</h3>
                    <table>
                        <thead><tr><th>Name</th><th>Booked</th><th>Came (adults / children)</th></tr></thead>
                        <tbody>
                            @foreach ($run['bookings'] as $booking)
                                <tr>
                                    <td>{{ $booking->tourist->name }}@if ($booking->note)<br><em>“{{ $booking->note }}”</em>@endif</td>
                                    <td>{{ $booking->party()->label() }}</td>
                                    <td class="sheet-box">____ / ____</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="sheet-note">Count who came and enter it in the app when you start the tour: the fee is only taken for those people.</p>
                </div>
            </div>

            @isset($run['then'])
                <p class="sheet-next"><strong>Next:</strong> {{ $run['then']['starts_at']->format('H:i') }} at {{ $run['then']['meeting'] }} (“{{ $run['then']['title'] }}”) · {{ $distance($run['then']['metres']) }}, about {{ $run['then']['walk_minutes'] }} min on foot · {{ max(0, $run['then']['gap_minutes']) }} min between the tours{{ $run['then']['tight'] ? ' – TIGHT' : '' }}</p>
            @endisset
        </section>
    @empty
        <p class="sheet-empty">No booked tours on this day.</p>
    @endforelse

    <footer class="sheet-foot">In an emergency call 112. Guest phone numbers and e-mail addresses are not printed – use the chat in the app.</footer>
</body>
</html>
