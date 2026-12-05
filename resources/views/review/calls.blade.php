<x-layout title="Call calendar">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">Verification calls</h1>
    <x-review-nav />
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section class="card p-6">
            <h2 class="panel-title">Booked calls ({{ $upcoming->count() }})</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($upcoming as $call)
                    <li class="flex flex-wrap items-center gap-3 py-3">
                        <span class="w-full font-bold sm:w-40">{{ $call->starts_at->format('D j M, H:i') }}</span>
                        <span class="flex-1">{{ $call->guide->name }}</span>
                        @if ($call->guide->verification)
                            <a class="link" href="{{ route('review.applications.show', $call->guide->verification) }}">Application</a>
                        @endif
                        <a class="btn btn-primary" href="{{ $call->link() }}" target="_blank" rel="noopener noreferrer">🎥 Join call</a>
                    </li>
                @empty
                    <li class="py-3 text-mist">No calls booked.</li>
                @endforelse
            </ul>
        </section>

        <div class="space-y-4">
            <section class="card space-y-3 p-5">
                <h2 class="panel-title">My weekly call hours</h2>
                <p class="text-sm text-mist">Guides can book {{ config('verification.call_minutes') }}-minute slots inside these hours, up to {{ config('verification.call_days_ahead') }} days ahead.</p>
                <x-week-hours :hours="$hours" :action="route('review.calls.hours')" />
            </section>
            <section class="card space-y-3 p-5">
                <h2 class="panel-title">Days off</h2>
                <form method="POST" action="{{ route('review.calls.block') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div><label class="label" for="day">Block a day</label><input class="input" id="day" type="date" name="day" min="{{ today()->toDateString() }}" required></div>
                    <button class="btn">Block</button>
                </form>
                <ul class="space-y-1 text-sm">
                    @foreach ($blocked as $day)
                        <li class="flex items-center gap-3">
                            <span class="font-semibold">{{ \Illuminate\Support\Carbon::parse($day->day)->format('D j F Y') }}</span>
                            <form method="POST" action="{{ route('review.calls.unblock', $day->id) }}">@csrf @method('DELETE') <button class="text-sm font-semibold text-rose-300 underline">Open again</button></form>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-layout>
