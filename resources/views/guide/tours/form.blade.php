<x-layout :title="$tour->exists ? 'Edit tour' : 'New tour'">
    @php
        $selectedTags = old('tags', $tour->exists ? $tour->tags->pluck('id')->all() : []);
        $selectedStops = old('stops', $tour->exists ? $tour->stops->pluck('id')->all() : []);
        $selectedLanguages = old('languages', $tour->languages ?? []);
    @endphp
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">{{ $tour->exists ? 'Edit tour' : 'Create a tour' }}</h1>
    @unless (auth()->user()->isVerifiedGuide())
        <p class="mb-4 rounded-xl border border-amber-400/40 bg-amber-400/10 p-3 text-sm text-amber-200">You are not verified yet. You can prepare this tour, but travellers will only see it after your verification.</p>
    @endunless

    <form method="POST" action="{{ $tour->exists ? route('guide.tours.update', $tour) : route('guide.tours.store') }}" class="card space-y-4 p-5">
        @csrf
        @if ($tour->exists) @method('PUT') @endif

        <div>
            <label class="label" for="title">Title</label>
            <input class="input" id="title" name="title" value="{{ old('title', $tour->title) }}" maxlength="120" required>
        </div>
        <div>
            <label class="label" for="description">What will you do together?</label>
            <textarea class="input" id="description" name="description" rows="4" maxlength="3000" required>{{ old('description', $tour->description) }}</textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <label class="label" for="city_id">City</label>
                <select class="input" id="city_id" name="city_id" required>
                    @foreach ($countries as $country)
                        <optgroup label="{{ $country->name }}">
                            @foreach ($country->cities as $city)
                                <option value="{{ $city->id }}" data-lat="{{ $city->lat }}" data-lng="{{ $city->lng }}" @selected(old('city_id', $tour->city_id) == $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="type">Type</label>
                <select class="input" id="type" name="type" required>
                    <option value="private" @selected(old('type', $tour->type?->value) === 'private')>Private – one party, date agreed with you</option>
                    <option value="group" @selected(old('type', $tour->type?->value) === 'group')>Group – fixed dates, anyone can join</option>
                </select>
            </div>
            <div>
                <label class="label" for="duration_minutes">Duration (minutes)</label>
                <input class="input" id="duration_minutes" type="number" name="duration_minutes" min="30" max="720" step="15" value="{{ old('duration_minutes', $tour->duration_minutes ?? 120) }}" required>
            </div>
            <div>
                <label class="label" for="price">Price per adult in € <span class="font-normal text-mist">(children pay {{ 100 - config('booking.child_discount') * 100 }}%, babies are free)</span></label>
                <input class="input" id="price" type="number" name="price" min="1" max="5000" step="0.5" value="{{ old('price', $tour->exists ? $tour->price_cents / 100 : '') }}" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="max_adults">Max adults</label>
                    <input class="input" id="max_adults" type="number" name="max_adults" min="1" max="30" value="{{ old('max_adults', $tour->max_adults ?? 6) }}" required>
                </div>
                <div>
                    <label class="label" for="max_children">Max children <span class="font-normal text-mist">(0 = adults only)</span></label>
                    <input class="input" id="max_children" type="number" name="max_children" min="0" max="30" value="{{ old('max_children', $tour->max_children ?? 4) }}" required>
                </div>
            </div>
            <div>
                <label class="label" for="status">Visibility</label>
                <select class="input" id="status" name="status">
                    <option value="published" @selected(old('status', $tour->status) === 'published')>Published</option>
                    <option value="draft" @selected(old('status', $tour->status) === 'draft')>Draft (hidden)</option>
                </select>
            </div>
        </div>

        <fieldset>
            <legend class="label">Languages</legend>
            <div class="flex flex-wrap gap-3">
                @foreach ($languages as $language)
                    <label class="flex items-center gap-1.5 text-sm"><input class="check" type="checkbox" name="languages[]" value="{{ $language }}" @checked(in_array($language, $selectedLanguages))> {{ $language }}</label>
                @endforeach
            </div>
        </fieldset>

        <fieldset>
            <legend class="label">Activities (1–5) <span class="font-normal text-mist">– these decide who gets your tour recommended</span></legend>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tags as $tag)
                    <label class="cursor-pointer rounded-full border border-line px-2.5 py-1 text-xs font-semibold has-checked:border-sun has-checked:bg-sun has-checked:text-night">
                        <input class="sr-only" type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags))> {{ $tag->emoji }} {{ $tag->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="included">What is included <span class="font-normal text-mist">(optional)</span></label>
                <textarea class="input" id="included" name="included" rows="2" maxlength="500" placeholder="Tastings, entrance tickets, bike rental…">{{ old('included', $tour->included) }}</textarea>
            </div>
            <div>
                <label class="label" for="not_included">What is not included <span class="font-normal text-mist">(optional)</span></label>
                <textarea class="input" id="not_included" name="not_included" rows="2" maxlength="500" placeholder="Lunch, transport to the meeting point…">{{ old('not_included', $tour->not_included) }}</textarea>
            </div>
        </div>

        {{-- stops.js turns this into a map: click a pin to add or remove a stop. Without JavaScript the list below still works. --}}
        <fieldset id="stop-picker" data-max="12"
            data-places="{{ json_encode($places->map(fn ($place) => ['id' => $place->id, 'name' => $place->name, 'city' => $place->city->name, 'city_id' => $place->city_id, 'lat' => (float) $place->lat, 'lng' => (float) $place->lng])) }}"
            data-selected="{{ json_encode(array_map('intval', $selectedStops)) }}"
            data-minutes="{{ json_encode((object) old('stop_minutes', $tour->exists ? $tour->stops->mapWithKeys(fn ($stop) => [$stop->id => $stop->pivot->minutes])->filter()->all() : [])) }}">
            <legend class="label">Stops on the tour <span class="font-normal text-mist">– the first stop is the meeting point</span></legend>

            <div data-stop-fallback>
                <select class="input h-40" id="stops" name="stops[]" multiple aria-label="Stops on the tour (hold Ctrl or ⌘ to pick several)">
                    @foreach ($places as $place)
                        <option value="{{ $place->id }}" @selected(in_array($place->id, $selectedStops))>{{ $place->city->name }} – {{ $place->name }}</option>
                    @endforeach
                </select>
            </div>

            <div data-stop-ui hidden class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <div>
                    <div data-stop-map class="stop-map card h-96 overflow-hidden" role="application" aria-label="Map of places. Click a pin to add it to the tour."></div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 text-sm text-mist">
                        <span>Click a pin to add it, click again to remove it. The map follows the city you choose above.</span>
                        <button type="button" class="link" data-stop-all>Show the whole world</button>
                    </p>
                </div>
                <div>
                    <p class="text-sm font-semibold" data-stop-hint aria-live="polite"></p>
                    <p class="mt-1 text-xs text-mist">“min” = how long you plan to stay at a stop (optional). Your calendar uses it to build a timed route for each day.</p>
                    <p class="mt-2 text-sm text-mist" data-stop-empty>No stops yet. Without stops, the meeting point is the city centre.</p>
                    <ol class="mt-2 space-y-2" data-stop-list></ol>
                </div>
            </div>
        </fieldset>

        <button class="btn btn-primary">{{ $tour->exists ? 'Save changes' : 'Create tour' }}</button>
    </form>

    @if ($tour->exists && $tour->isGroup())
        <section class="card mt-6 space-y-3 p-5">
            <h2 class="text-lg font-bold">Dates for this group tour</h2>
            @forelse ($tour->slots as $slot)
                <div class="flex items-center gap-3 text-sm">
                    <span class="font-semibold">{{ $slot->starts_at->format('D j M Y, H:i') }}</span>
                    <span class="text-mist">{{ $slot->booked }} / {{ $slot->capacity }} booked</span>
                    @if ($slot->booked === 0)
                        <form method="POST" action="{{ route('guide.slots.destroy', [$tour, $slot]) }}" class="ml-auto">
                            @csrf @method('DELETE')
                            <button class="text-sm font-semibold text-rose-300 underline">Remove</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-mist">No dates yet – travellers cannot book until you add one.</p>
            @endforelse

            <form method="POST" action="{{ route('guide.slots.store', $tour) }}" class="flex flex-wrap items-end gap-3 border-t border-line pt-3">
                @csrf
                <div>
                    <label class="label" for="starts_at">Start</label>
                    <input class="input" id="starts_at" type="datetime-local" name="starts_at" required>
                </div>
                <div>
                    <label class="label" for="capacity">Places</label>
                    <input class="input w-24" id="capacity" type="number" name="capacity" min="1" max="{{ $tour->max_group_size }}" value="{{ $tour->max_group_size }}" required>
                </div>
                <button class="btn">Add date</button>
            </form>
        </section>
    @endif
</x-layout>
