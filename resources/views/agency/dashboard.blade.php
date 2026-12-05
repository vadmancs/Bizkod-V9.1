<x-layout :title="$agency->name">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">{{ $agency->name }}</h1>
            <p class="text-mist">Give your badge of approval to guides you trust. @if ($agency->city) You also review guide applications in {{ $agency->city->name }}. @endif</p>
        </div>
        <a class="btn btn-primary" href="{{ route('review.applications.index') }}">Guide verification →</a>
    </div>

    <dl class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-4"><dt class="text-sm text-mist">Waiting for your answer</dt><dd class="text-2xl font-extrabold">{{ $pending->count() }}</dd></div>
        <div class="card p-4"><dt class="text-sm text-mist">Guides with your badge</dt><dd class="text-2xl font-extrabold">{{ $badges->count() }}</dd></div>
        <div class="card p-4"><dt class="text-sm text-mist">Tours sold with you</dt><dd class="text-2xl font-extrabold">{{ $tourCount }}</dd></div>
    </dl>

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="card p-6">
            <h2 class="panel-title">Badge requests</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($pending as $application)
                    @php $guide = $application->guide; @endphp
                    <li class="space-y-2 py-3">
                        <p><a class="font-bold link" href="{{ route('guides.show', $guide) }}">{{ $guide->name }}</a>
                            <span class="text-mist">· {{ $guide->guideProfile?->city?->name ?? 'no city yet' }} · ★ {{ number_format($guide->guideProfile?->rating_avg ?? 0, 1) }} ({{ $guide->guideProfile?->rating_count ?? 0 }})</span>
                            @if ($guide->verification) <span @class(['chip', 'chip-'.$guide->verification->status->tone()])>{{ $guide->verification->status->label() }}</span> @endif</p>
                        @if ($application->message) <p class="text-mist">“{{ $application->message }}”</p> @endif
                        <form method="POST" action="{{ route('agency.applications.decide', $application) }}" class="flex gap-2">
                            @csrf
                            <button class="btn btn-primary" name="decision" value="approved">Give the badge</button>
                            <button class="btn" name="decision" value="rejected">Decline</button>
                        </form>
                    </li>
                @empty
                    <li class="py-3 text-mist">No open requests.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-6">
            <h2 class="panel-title">Guides with your badge</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @forelse ($badges as $badge)
                    <li class="flex flex-wrap items-center gap-3 py-2">
                        <span class="flex-1"><a class="link" href="{{ route('guides.show', $badge->guide) }}">{{ $badge->guide->name }}</a>
                            <span class="text-mist">· {{ $badge->guide->guideProfile?->city?->name }} · since {{ $badge->granted_at->format('M Y') }}</span></span>
                        <form method="POST" action="{{ route('agency.badges.revoke', $badge) }}">@csrf @method('DELETE') <button class="font-semibold text-rose-300 underline">Take back</button></form>
                    </li>
                @empty
                    <li class="py-3 text-mist">Nobody yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layout>
