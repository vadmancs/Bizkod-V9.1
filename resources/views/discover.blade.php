<x-layout title="Discover">
    @php
        $checked = fn (string $key, int $id) => in_array($id, array_map('intval', $filters[$key] ?? []), true);
        $tabs = ['tours' => ['Tours', $tours->total()], 'guides' => ['Guides', $guides->total()], 'places' => ['Places', $places->total()]];
    @endphp

    @if ($destinations)
        @php
            $first = $destinations[0];
            $longest = max(array_map('mb_strlen', explode(' ', $first['name'])));
        @endphp
        <x-slot:hero>
            <section id="hero" class="hero" aria-roledescription="carousel" aria-label="Destinations" data-destinations="{{ json_encode($destinations) }}">
                <div class="hero-bg" aria-hidden="true">
                    @foreach ($destinations as $i => $place)
                        <img src="{{ $place['photo'] }}" alt="" @class(['hero-photo', 'is-active' => $i === 0]) loading="{{ $i === 0 ? 'eager' : 'lazy' }}" data-index="{{ $i }}">
                    @endforeach
                </div>
                <div class="hero-shade" aria-hidden="true"></div>

                <div class="hero-inner">
                    <div class="hero-copy" aria-live="polite">
                        <span class="hero-rule" aria-hidden="true"></span>
                        <p class="hero-sub" data-hero-sub>{{ $first['region'] }}</p>
                        <h1 @class(['hero-title', 'is-long' => $longest > 7 && $longest <= 10, 'is-xlong' => $longest > 10]) data-hero-title>{{ $first['name'] }}</h1>
                        <p class="hero-meta" data-hero-meta>{{ trans_choice(':count tour|:count tours', $first['tours']) }} with people who live there</p>
                        <a class="btn btn-primary mt-6" href="{{ $first['url'] }}" data-hero-link><span>See tours in <span data-hero-link-name>{{ $first['name'] }}</span></span></a>
                    </div>

                    <div class="hero-rail">
                        <ul class="hero-cards" data-hero-cards>
                            @foreach ($destinations as $i => $place)
                                <li class="hero-card-item" data-index="{{ $i }}" @if($i === 0) hidden @endif>
                                    <a class="hero-card" href="{{ $place['url'] }}" data-index="{{ $i }}" aria-label="Show {{ $place['name'] }}">
                                        <img src="{{ $place['photo'] }}" alt="" loading="lazy">
                                        <span class="hero-card-label">{{ $place['name'] }}<small>{{ $place['region'] }}</small></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="hero-controls">
                            <button type="button" class="glass-btn" data-hero-prev aria-label="Previous destination"><x-icon name="arrow-left" /></button>
                            <button type="button" class="glass-btn" data-hero-next aria-label="Next destination"><x-icon name="arrow-right" /></button>
                            <div class="hero-progress" aria-hidden="true"><span data-hero-bar></span></div>
                            <p class="hero-count"><span class="sr-only">Destination </span><span data-hero-count>01</span><span class="hero-total"> / {{ str_pad(count($destinations), 2, '0', STR_PAD_LEFT) }}</span></p>
                        </div>
                    </div>
                </div>
            </section>
        </x-slot:hero>
    @endif

    <div class="mb-6 flex flex-wrap items-end justify-between gap-3 border-t border-line pt-8">
        <div>
            <h2 class="section-title">Find your tour</h2>
            @if ($personalised && $hasTaste)
                <p class="mt-1 text-mist">Sorted for you, based on what you liked so far.</p>
            @elseif ($personalised)
                <p class="mt-1 text-mist">Personal recommendations are on, but we do not know your taste yet.
                    <a class="link" href="{{ route('swipe.index') }}">Swipe a few cards</a> and this list will be sorted for you.</p>
            @elseif (auth()->check())
                {{-- One click: switches personalisation on and opens the Swipe screen. --}}
                <form method="POST" action="{{ route('privacy.consent') }}" class="mt-1 flex flex-wrap items-center gap-x-2 text-mist">
                    @csrf @method('PUT')
                    <input type="hidden" name="personalization_consent" value="1">
                    <input type="hidden" name="then" value="swipe">
                    <span>Tours led by people who live there.</span>
                    <button class="link cursor-pointer">Turn on personal recommendations</button>
                </form>
            @else
                <p class="mt-1 text-mist">Tours led by people who live there. <a class="link" href="{{ route('register') }}">Turn on personal recommendations</a></p>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('discover') }}#explore" class="grid gap-6 lg:grid-cols-[19rem_minmax(0,1fr)]">
        <input type="hidden" name="show" value="{{ $show }}">

        {{-- Filters --}}
        <aside class="card h-fit space-y-4 p-4">
            <div>
                <label class="label" for="q">Search</label>
                <input class="input" id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" placeholder="wine, Subotica, Milica…">
            </div>

            <details class="group" @if(!empty($filters['regions']) || !empty($filters['cities'])) open @endif>
                <summary class="label flex cursor-pointer list-none items-center justify-between">
                    <span>Where <span class="font-normal text-mist">(default: all of Serbia)</span></span>
                    <span class="text-mist/70 transition group-open:rotate-180" aria-hidden="true">▾</span>
                </summary>
                <div class="max-h-64 space-y-2 overflow-y-auto pr-1">
                    @foreach ($regions as $region)
                        <div>
                            <label class="flex items-center gap-2 text-sm font-semibold">
                                <input class="check" type="checkbox" name="regions[]" value="{{ $region->id }}" @checked($checked('regions', $region->id))> {{ $region->name }}
                            </label>
                            <div class="mt-1 ml-6 space-y-1">
                                @foreach ($region->cities as $city)
                                    <label class="flex items-center gap-2 text-sm text-paper/85">
                                        <input class="check" type="checkbox" name="cities[]" value="{{ $city->id }}" @checked($checked('cities', $city->id))> {{ $city->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>

            <details class="group" @if(!empty($filters['tags'])) open @endif>
                <summary class="label flex cursor-pointer list-none items-center justify-between">
                    <span>Activity</span>
                    <span class="text-mist/70 transition group-open:rotate-180" aria-hidden="true">▾</span>
                </summary>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($tags as $tag)
                        <label class="cursor-pointer rounded-full border border-line px-2.5 py-1 text-xs font-semibold has-checked:border-sun has-checked:bg-sun has-checked:text-night">
                            <input class="sr-only" type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked($checked('tags', $tag->id))> {{ $tag->emoji }} {{ $tag->name }}
                        </label>
                    @endforeach
                </div>
            </details>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="type">Type</label>
                    <select class="input" id="type" name="type">
                        <option value="">Any</option>
                        <option value="private" @selected(($filters['type'] ?? '') === 'private')>Private</option>
                        <option value="group" @selected(($filters['type'] ?? '') === 'group')>Group</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="language">Language</label>
                    <select class="input" id="language" name="language">
                        <option value="">Any</option>
                        @foreach (config('marketplace.languages') as $language)
                            <option @selected(($filters['language'] ?? '') === $language)>{{ $language }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="max_price">Max price €</label>
                    <input class="input" id="max_price" type="number" name="max_price" min="1" max="10000" value="{{ $filters['max_price'] ?? '' }}">
                </div>
                <div>
                    <label class="label" for="max_hours">Max hours</label>
                    <input class="input" id="max_hours" type="number" name="max_hours" min="1" max="24" value="{{ $filters['max_hours'] ?? '' }}">
                </div>
            </div>
            <div>
                <label class="label" for="date">Date</label>
                <input class="input" id="date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ $filters['date'] ?? '' }}">
            </div>
            <label class="flex items-center gap-2 text-sm font-semibold">
                <input class="check" type="checkbox" name="verified" value="1" @checked($filters['verified'] ?? false)> ✔ Agency-approved guides only
            </label>

            <div class="flex gap-2">
                <button class="btn btn-primary flex-1">Apply</button>
                <a class="btn" href="{{ route('discover', ['show' => $show]) }}#explore">Reset</a>
            </div>
        </aside>

        {{-- Results --}}
        <section class="min-w-0 space-y-4">
            <div id="map" class="card h-64 overflow-hidden sm:h-80 2xl:h-96" data-markers="{{ json_encode($markers) }}" role="application" aria-label="Map of results"></div>

            <div class="flex gap-1 rounded-full bg-raised p-1 text-sm font-semibold" role="tablist">
                @foreach ($tabs as $key => [$label, $count])
                    <button name="show" value="{{ $key }}" role="tab" aria-selected="{{ $show === $key ? 'true' : 'false' }}"
                        @class(['flex-1 rounded-full px-3 py-1.5', $show === $key ? 'bg-panel text-sun shadow-sm' : 'text-mist hover:text-paper'])>
                        {{ $label }} <span class="text-mist/70">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            @if ($show === 'tours')
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 min-[2000px]:grid-cols-5">
                    @forelse ($tours as $tour)
                        <x-tour-card :tour="$tour" />
                    @empty
                        <p class="text-mist">No tours match these filters. Try removing one.</p>
                    @endforelse
                </div>
            @elseif ($show === 'guides')
                <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                    @forelse ($guides as $guide)
                        <a href="{{ route('guides.show', $guide) }}" class="card flex gap-4 p-4 transition hover:shadow-md">
                            <div class="cover-{{ $guide->id % 6 }} flex size-14 shrink-0 items-center justify-center rounded-full text-xl font-extrabold text-white">{{ mb_substr($guide->name, 0, 1) }}</div>
                            <div class="min-w-0">
                                <h3 class="font-bold">{{ $guide->name }}</h3>
                                <p class="text-sm text-mist">{{ $guide->guideProfile->headline }}</p>
                                <p class="mt-1 text-sm text-mist">{{ $guide->guideProfile->city->label() }} · <x-rating :average="$guide->guideProfile->rating_avg" :count="$guide->guideProfile->rating_count" /> · {{ $guide->tours_count }} tours</p>
                                @foreach ($guide->badges as $badge)
                                    <span class="chip chip-verified mt-2">✔ Approved by {{ $badge->agency->name }}</span>
                                @endforeach
                            </div>
                        </a>
                    @empty
                        <p class="text-mist">No guides match these filters.</p>
                    @endforelse
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 min-[2000px]:grid-cols-5">
                    @forelse ($places as $place)
                        <a href="{{ route('places.show', $place) }}" class="card card-link flex flex-col overflow-hidden">
                            <div class="photo-cover h-32"><img src="{{ $place->photoUrl() }}" alt="" loading="lazy"></div>
                            <div class="flex flex-1 flex-col gap-2 p-4">
                            @if ($place->rec_reason ?? null)
                                <span class="chip chip-reason self-start">✨ {{ $place->rec_reason }}</span>
                            @endif
                            <h3 class="font-bold">{{ $place->tags->first()?->emoji }} {{ $place->name }}</h3>
                            <p class="text-sm text-mist">{{ $place->city->label() }}</p>
                            <p class="text-sm text-mist">{{ Str::limit($place->description, 110) }}</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($place->tags as $tag)
                                    <span class="chip">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                            </div>
                        </a>
                    @empty
                        <p class="text-mist">No places match these filters.</p>
                    @endforelse
                </div>
            @endif

            {{ ['tours' => $tours, 'guides' => $guides, 'places' => $places][$show]->links() }}
        </section>
    </form>
</x-layout>
