<x-layout title="Guide profile">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Your guide profile</h1>
    <p class="mb-4 text-stone-600">This is what travellers see before they book with you.</p>

    <form method="POST" action="{{ route('guide.profile.update') }}" class="card space-y-4 p-5">
        @csrf @method('PUT')
        <div>
            <label class="label" for="headline">Headline</label>
            <input class="input" id="headline" name="headline" value="{{ old('headline', $profile->headline) }}" maxlength="120" placeholder="e.g. Street food walks with a local cook" required>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="city_id">Your city</label>
                <select class="input" id="city_id" name="city_id" required>
                    @foreach ($countries as $country)
                        <optgroup label="{{ $country->name }}">
                            @foreach ($country->cities as $city)
                                <option value="{{ $city->id }}" @selected(old('city_id', $profile->city_id) == $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="years_experience">Years of guiding</label>
                <input class="input" id="years_experience" type="number" name="years_experience" min="0" max="60" value="{{ old('years_experience', $profile->years_experience) }}" required>
            </div>
        </div>
        <fieldset>
            <legend class="label">Languages you guide in</legend>
            <div class="flex flex-wrap gap-3">
                @foreach ($languages as $language)
                    <label class="flex items-center gap-1.5 text-sm"><input class="check" type="checkbox" name="languages[]" value="{{ $language }}" @checked(in_array($language, old('languages', $profile->languages ?? [])))> {{ $language }}</label>
                @endforeach
            </div>
        </fieldset>
        <div>
            <label class="label" for="bio">About you</label>
            <textarea class="input" id="bio" name="bio" rows="4" maxlength="2000">{{ old('bio', $user->bio) }}</textarea>
        </div>
        <button class="btn btn-primary">Save profile</button>
    </form>
</x-layout>
