<x-layout title="My reviews">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">My reviews</h1>
            <p class="text-mist">Only travellers who really went on one of your tours can write a review. You can answer each one in public.</p>
        </div>
        <a class="btn" href="{{ route('guides.show', auth()->user()) }}">See my public page</a>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
        <section class="card space-y-3 p-5">
            <p class="text-5xl font-extrabold">{{ $total > 0 ? number_format($profile?->rating_avg ?? 0, 1) : '–' }} <span class="text-2xl text-amber-400">★</span></p>
            <p class="text-sm text-mist">{{ $total }} {{ Str::plural('review', $total) }}</p>
            <div class="space-y-1 text-sm">
                @foreach ([5, 4, 3, 2, 1] as $stars)
                    <div class="flex items-center gap-2">
                        <span class="w-8 shrink-0 text-mist">{{ $stars }} ★</span>
                        <meter class="h-2 flex-1" min="0" max="{{ max(1, $total) }}" value="{{ $counts[$stars] ?? 0 }}"></meter>
                        <span class="w-6 text-right tabular-nums text-mist">{{ $counts[$stars] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="space-y-3">
            @forelse ($reviews as $review)
                <article class="card space-y-2 p-5 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <x-stars :rating="$review->rating" />
                        <span class="text-mist">{{ $review->tourist->name }} · {{ $review->tour->title }} · {{ $review->created_at->format('j M Y') }}</span>
                    </div>
                    @if ($review->comment) <p class="text-paper">“{{ $review->comment }}”</p> @else <p class="text-mist">No text, only stars.</p> @endif

                    <form method="POST" action="{{ route('guide.reviews.reply', $review) }}" class="space-y-2 border-t border-line pt-3">
                        @csrf @method('PUT')
                        <label class="label" for="reply-{{ $review->id }}">{{ $review->reply ? 'Your answer (shown under the review)' : 'Answer in public' }}</label>
                        <textarea class="input" id="reply-{{ $review->id }}" name="reply" rows="2" maxlength="1000" minlength="2" required placeholder="Thank the guest, or explain what happened.">{{ $review->reply }}</textarea>
                        <button class="btn">{{ $review->reply ? 'Change my answer' : 'Publish answer' }}</button>
                    </form>
                </article>
            @empty
                <div class="card p-6 text-mist">No reviews yet. They appear here after your first finished tour.</div>
            @endforelse
            {{ $reviews->links() }}
        </div>
    </div>
</x-layout>
