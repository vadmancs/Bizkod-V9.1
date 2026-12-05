<x-layout :title="$guide->name">
    @php $profile = $guide->guideProfile; @endphp
    <div class="card flex flex-col gap-5 p-6 sm:flex-row">
        @if ($profile->photo)
            <img class="size-24 shrink-0 rounded-full object-cover" src="{{ route('guides.photo', $guide) }}" alt="Photo of {{ $guide->name }}">
        @else
            <div class="cover-{{ $guide->id % 6 }} flex size-24 shrink-0 items-center justify-center rounded-full text-4xl font-extrabold text-white">{{ mb_substr($guide->name, 0, 1) }}</div>
        @endif
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ $guide->name }}</h1>
            <p class="text-lg text-paper/85">{{ $profile->headline }}</p>
            <p class="mt-1 text-mist">{{ $profile->city->name }}, {{ $profile->city->country->name }} · ★ {{ number_format($profile->rating_avg, 1) }} ({{ $profile->rating_count }} reviews) · {{ $profile->years_experience }} years guiding</p>
            <p class="mt-1 text-sm text-mist">Speaks {{ implode(', ', $profile->languages) }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($guide->isVerifiedGuide())
                    <span class="chip chip-good">✔ Licensed guide – documents checked</span>
                    @if ($guide->verification->ministry_confirmed_at) <span class="chip chip-good">✔ Confirmed by the Ministry</span> @endif
                @else
                    <span class="chip chip-warn">Not verified yet – hidden from travellers</span>
                @endif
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
                <p class="mt-4 max-w-2xl leading-relaxed text-paper">{{ $guide->bio }}</p>
            @endif
        </div>
    </div>

    <h2 class="mt-8 mb-3 text-xl font-bold">Tours with {{ Str::before($guide->name, ' ') }}</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
        @forelse ($tours as $tour)
            <x-tour-card :tour="$tour" />
        @empty
            <p class="text-mist">No tours published yet.</p>
        @endforelse
    </div>

    <h2 class="mt-8 mb-1 text-xl font-bold">Reviews</h2>
    <p class="mb-3 text-sm text-mist">Only travellers who really went on a tour can write a review.</p>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @forelse ($reviews as $review)
            <article class="card space-y-1 p-4 text-sm">
                <p class="font-bold text-amber-400" aria-label="{{ $review->rating }} of 5 stars">{{ str_repeat('★', $review->rating) }}<span class="text-mist/40">{{ str_repeat('★', 5 - $review->rating) }}</span></p>
                @if ($review->comment) <p class="text-paper">“{{ $review->comment }}”</p> @endif
                <p class="text-mist">{{ Str::before($review->tourist->name, ' ') }} · {{ $review->tour->title }} · {{ $review->created_at->format('M Y') }}</p>
            </article>
        @empty
            <p class="text-mist">No written reviews yet.</p>
        @endforelse
    </div>
</x-layout>
