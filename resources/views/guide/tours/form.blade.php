<x-layout :title="$tour->exists ? 'Edit tour' : 'New tour'">
    @php
        $selectedTags = old('tags', $tour->exists ? $tour->tags->pluck('id')->all() : []);
        $selectedStops = old('stops', $tour->exists ? $tour->stops->pluck('id')->all() : []);
        $selectedLanguages = old('languages', $tour->languages ?? []);
    @endphp
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">{{ $tour->exists ? 'Edit tour' : 'Create a tour' }}</h1>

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
                                <option value="{{ $city->id }}" @selected(old('city_id', $tour->city_id) == $city->id)>{{ $city->name }}</option>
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
                <label class="label" for="price">Price in € <span class="font-normal text-stone-500">(group: per person · private: whole group)</span></label>
                <input class="input" id="price" type="number" name="price" min="1" max="5000" step="0.5" value="{{ old('price', $tour->exists ? $tour->price_cents / 100 : '') }}" required>
            </div>
            <div>
                <label class="label" for="max_group_size">Max people</label>
                <input class="input" id="max_group_size" type="number" name="max_group_size" min="1" max="30" value="{{ old('max_group_size', $tour->max_group_size ?? 6) }}" required>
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
            <legend class="label">Activities (1–5) <span class="font-normal text-stone-500">– these decide who gets your tour recommended</span></legend>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tags as $tag)
                    <label class="cursor-pointer rounded-full border border-stone-300 px-2.5 py-1 text-xs font-semibold has-checked:border-teal-700 has-checked:bg-teal-700 has-checked:text-white">
                        <input class="sr-only" type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags))> {{ $tag->emoji }} {{ $tag->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div>
            <label class="label" for="stops">Stops on the tour <span class="font-normal text-stone-500">(hold Ctrl / ⌘ to pick several)</span></label>
            <select class="input h-40" id="stops" name="stops[]" multiple>
                @foreach ($places as $place)
                    <option value="{{ $place->id }}" @selected(in_array($place->id, $selectedStops))>{{ $place->city->name }} – {{ $place->name }}</option>
                @endforeach
            </select>
        </div>

        <button class="btn btn-primary">{{ $tour->exists ? 'Save changes' : 'Create tour' }}</button>
    </form>

    @if ($tour->exists && $tour->isGroup())
        <section class="card mt-6 space-y-3 p-5">
            <h2 class="text-lg font-bold">Dates for this group tour</h2>
            @forelse ($tour->slots as $slot)
                <div class="flex items-center gap-3 text-sm">
                    <span class="font-semibold">{{ $slot->starts_at->format('D j M Y, H:i') }}</span>
                    <span class="text-stone-500">{{ $slot->booked }} / {{ $slot->capacity }} booked</span>
                    @if ($slot->booked === 0)
                        <form method="POST" action="{{ route('guide.slots.destroy', [$tour, $slot]) }}" class="ml-auto">
                            @csrf @method('DELETE')
                            <button class="text-sm font-semibold text-rose-700 underline">Remove</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-stone-500">No dates yet – travellers cannot book until you add one.</p>
            @endforelse

            <form method="POST" action="{{ route('guide.slots.store', $tour) }}" class="flex flex-wrap items-end gap-3 border-t border-stone-200 pt-3">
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
