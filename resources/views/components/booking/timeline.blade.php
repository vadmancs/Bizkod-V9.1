@props(['booking'])
{{-- The evidence log. Both sides see the same facts; exact GPS points are never shown, only the distance. --}}
<section class="card p-5">
    <h2 class="panel-title">What happened</h2>
    <ol class="mt-3 space-y-3 border-l-2 border-stone-200 pl-4 text-sm">
        @foreach ($booking->events as $event)
            <li>
                <p class="font-semibold">{{ $event->label() }}</p>
                <p class="text-stone-500">
                    {{ $event->created_at->format('j M, H:i:s') }}
                    @if ($event->actor) · {{ $event->actor->name }} @endif
                    @if ($event->distance_m !== null)
                        · <span @class(['font-semibold', $event->distance_m <= config('booking.arrival_radius_m') ? 'text-teal-700' : 'text-rose-700'])>{{ number_format($event->distance_m) }} m from the meeting point</span>
                    @elseif ($event->type === \App\Models\BookingEvent::ARRIVED)
                        · <span class="font-semibold text-rose-700">no location shared</span>
                    @endif
                </p>
                @foreach ($event->details ?? [] as $key => $value)
                    @continue($key === 'simulated_location')
                    <p class="text-stone-600">{{ Str::of($key)->replace('_', ' ')->ucfirst() }}: {{ is_bool($value) ? ($value ? 'yes' : 'no') : $value }}</p>
                @endforeach
            </li>
        @endforeach
    </ol>
</section>
