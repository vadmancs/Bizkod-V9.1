@props(['review', 'showTour' => false])
{{-- One review with the guide's answer. Needs: tourist (and tour when showTour). --}}
<article class="card space-y-1 p-4 text-sm">
    <x-stars :rating="$review->rating" />
    @if ($review->comment) <p class="text-paper">“{{ $review->comment }}”</p> @endif
    <p class="text-mist">{{ Str::before($review->tourist->name, ' ') }} @if ($showTour) · {{ $review->tour->title }} @endif · {{ $review->created_at->format('M Y') }} · <span title="Written after a booking on this site">✔ verified booking</span></p>
    @if ($review->reply)
        <p class="mt-2 rounded-xl bg-raised p-3 text-paper/85"><span class="font-semibold">Answer from the guide:</span> {{ $review->reply }}</p>
    @endif
</article>
