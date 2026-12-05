<x-layout :title="$guide->name">
    @php $profile = $guide->guideProfile; @endphp
    <div class="card flex flex-col gap-5 p-6 sm:flex-row">
        <div class="cover-{{ $guide->id % 6 }} flex size-24 shrink-0 items-center justify-center rounded-full text-4xl font-extrabold text-white">{{ mb_substr($guide->name, 0, 1) }}</div>
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ $guide->name }}</h1>
            <p class="text-lg text-stone-700">{{ $profile->headline }}</p>
            <p class="mt-1 text-stone-500">{{ $profile->city->name }}, {{ $profile->city->country->name }} · ★ {{ number_format($profile->rating_avg, 1) }} ({{ $profile->rating_count }} reviews) · {{ $profile->years_experience }} years guiding</p>
            <p class="mt-1 text-sm text-stone-500">Speaks {{ implode(', ', $profile->languages) }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse ($guide->badges as $badge)
                    <span class="chip chip-verified">✔ Approved by {{ $badge->agency->name }} since {{ $badge->granted_at->format('M Y') }}</span>
                @empty
                    <span class="chip">Independent local host</span>
                @endforelse
                @if ($cancellations > 0)
                    <span class="chip chip-warn">⚠ Cancelled {{ $cancellations }} {{ Str::plural('booking', $cancellations) }} in the last {{ config('booking.guide_cancellation_limit.days') }} days</span>
                @endif
            </div>
            @if ($guide->bio)
                <p class="mt-4 max-w-2xl leading-relaxed text-stone-800">{{ $guide->bio }}</p>
            @endif
        </div>
    </div>

    <h2 class="mt-8 mb-3 text-xl font-bold">Tours with {{ Str::before($guide->name, ' ') }}</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
        @forelse ($tours as $tour)
            <x-tour-card :tour="$tour" />
        @empty
            <p class="text-stone-500">No tours published yet.</p>
        @endforelse
    </div>
</x-layout>
