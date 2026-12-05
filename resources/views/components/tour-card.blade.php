@props(['tour'])
{{-- Needs: tags, city.country, guide.badges --}}
<a href="{{ route('tours.show', $tour) }}" class="card group flex flex-col overflow-hidden transition hover:shadow-md">
    <div class="cover-{{ $tour->id % 6 }} relative flex h-28 items-center justify-center text-5xl">
        <span aria-hidden="true">{{ $tour->tags->first()?->emoji ?? '📍' }}</span>
        <span class="chip absolute top-2 left-2 bg-white/90">{{ $tour->type->label() }}</span>
        @if ($tour->guide->badges->isNotEmpty())
            <span class="chip chip-verified absolute top-2 right-2 bg-white/95">✔ Agency approved</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($tour->rec_reason ?? null)
            <span class="chip chip-reason self-start">✨ {{ $tour->rec_reason }}</span>
        @endif
        <h3 class="font-bold leading-snug group-hover:text-teal-800">{{ $tour->title }}</h3>
        <p class="text-sm text-stone-500">{{ $tour->city->name }}, {{ $tour->city->country->name }} · with {{ $tour->guide->name }}</p>
        <div class="flex flex-wrap gap-1">
            @foreach ($tour->tags as $tag)
                <span class="chip">{{ $tag->emoji }} {{ $tag->name }}</span>
            @endforeach
        </div>
        <p class="mt-auto pt-2 text-sm"><span class="font-bold">{{ $tour->priceLabel() }}</span> <span class="text-stone-500">· {{ $tour->durationLabel() }}</span></p>
    </div>
</a>
