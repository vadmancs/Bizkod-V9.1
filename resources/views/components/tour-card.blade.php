@props(['tour'])
{{-- Needs: tags, city.region, guide.badges, stops. Optional: reviews_count + reviews_avg_rating (withCount / withAvg). --}}
<a href="{{ route('tours.show', $tour) }}" class="card card-link group flex flex-col overflow-hidden">
    <div class="photo-cover relative h-36">
        <img src="{{ $tour->photoUrl() }}" alt="" loading="lazy">
        <span class="chip absolute top-2 left-2 bg-night/80 text-paper">{{ $tour->type->label() }}</span>
        @if ($tour->guide->badges->isNotEmpty())
            <span class="chip chip-verified absolute top-2 right-2 bg-night/80 text-paper">✔ Agency approved</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($tour->rec_reason ?? null)
            <span class="chip chip-reason self-start">✨ {{ $tour->rec_reason }}</span>
        @endif
        <h3 class="font-bold leading-snug group-hover:text-sun">{{ $tour->title }}</h3>
        <p class="text-sm text-mist">{{ $tour->city->label() }} · with {{ $tour->guide->name }}</p>
        <div class="flex flex-wrap gap-1">
            @foreach ($tour->tags as $tag)
                <span class="chip">{{ $tag->emoji }} {{ $tag->name }}</span>
            @endforeach
        </div>
        <p class="mt-auto flex flex-wrap items-center justify-between gap-x-3 pt-2 text-sm">
            <span><span class="font-bold">{{ $tour->priceLabel() }}</span> <span class="text-mist">· {{ $tour->durationLabel() }}</span></span>
            @if (($tour->reviews_count ?? 0) > 0)
                <span><span class="text-amber-400">★</span> {{ number_format((float) $tour->reviews_avg_rating, 1) }} <span class="text-mist">({{ $tour->reviews_count }})</span></span>
            @endif
        </p>
    </div>
</a>
