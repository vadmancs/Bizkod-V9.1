<x-layout :title="$place->name">
    <div class="photo-cover page-photo mb-4" aria-hidden="true"><img src="{{ $place->photoUrl() }}" alt=""></div>
    <div class="card p-6">
        <p class="text-sm font-semibold text-mist">Place · {{ $place->city->label() }}</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ $place->tags->first()?->emoji }} {{ $place->name }}</h1>
        <div class="mt-3 flex flex-wrap gap-1">
            @foreach ($place->tags as $tag)
                <span class="chip">{{ $tag->emoji }} {{ $tag->name }}</span>
            @endforeach
        </div>
        <p class="mt-4 text-lg leading-relaxed text-paper">{{ $place->description }}</p>
    </div>

    <div id="map" class="card mt-4 h-56 overflow-hidden" role="application" aria-label="Map"
        data-markers="{{ json_encode([['lat' => $place->lat, 'lng' => $place->lng, 'title' => $place->name, 'subtitle' => $place->city->name, 'url' => route('places.show', $place)]]) }}"></div>

    <h2 class="mt-8 mb-3 text-xl font-bold">Tours that stop here</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
        @forelse ($tours as $tour)
            <x-tour-card :tour="$tour" />
        @empty
            <p class="text-mist">No tours visit this place yet.</p>
        @endforelse
    </div>
</x-layout>
