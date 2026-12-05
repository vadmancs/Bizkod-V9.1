<x-layout title="Guide profile">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Your guide profile</h1>
    <p class="mb-4 text-mist">This is what travellers see before they book with you.</p>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <form method="POST" action="{{ route('guide.profile.update') }}" enctype="multipart/form-data" class="card space-y-4 p-5">
        @csrf @method('PUT')
        <div class="flex flex-wrap items-center gap-4">
            @if ($profile->photo)
                <img class="size-20 rounded-full object-cover" src="{{ route('guides.photo', $user) }}?v={{ $profile->updated_at?->timestamp }}" alt="Your profile photo">
            @else
                <div class="cover-{{ $user->id % 6 }} flex size-20 items-center justify-center rounded-full text-3xl font-extrabold text-white">{{ mb_substr($user->name, 0, 1) }}</div>
            @endif
            <div class="flex-1">
                <label class="label" for="photo">Profile photo <span class="font-normal text-mist">JPG or PNG, max 4 MB</span></label>
                <input class="input" id="photo" type="file" name="photo" accept="image/jpeg,image/png">
            </div>
        </div>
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
        @if ($profile->terms_accepted_at)
            <p class="text-xs text-mist">✔ You accepted the guide terms on {{ $profile->terms_accepted_at->format('j F Y') }}.</p>
        @else
            <label class="flex items-start gap-2 rounded-xl border border-line p-3 text-sm">
                <input class="check mt-0.5" type="checkbox" name="guide_terms" value="1" required @checked(old('guide_terms'))>
                <span>I accept the {{ config('booking.platform_fee_rate') * 100 }}% commission (only for the people who really came), the payout after the tour when the time for complaints has passed, and the platform's <a class="link" href="{{ route('terms') }}" target="_blank" rel="noopener">cancellation and dispute rules</a>.</span>
            </label>
        @endif
        <button class="btn btn-primary">Save profile</button>
    </form>

    <div class="space-y-4">
        <section class="card space-y-2 p-5 text-sm">
            <h2 class="panel-title">Before your tours go live</h2>
            @php
                $checks = [
                    ['Verified as a licensed guide', $user->isVerifiedGuide(), route('guide.verification.show')],
                    ['Profile saved', $profile->exists, null],
                    ['At least one published tour', $user->tours()->where('status', 'published')->exists(), route('guide.tours.index')],
                    ['Working hours set', $user->availabilities()->exists(), route('guide.calendar')],
                    ['Payout details complete (needed to be paid)', $user->canBePaid(), route('guide.payout.edit')],
                ];
            @endphp
            <ul class="space-y-1">
                @foreach ($checks as [$label, $done, $url])
                    <li><span @class(['font-bold', $done ? 'text-sun' : 'text-rose-300'])>{{ $done ? '✓' : '✗' }}</span>
                        @if ($url && ! $done) <a class="link" href="{{ $url }}">{{ $label }}</a> @else {{ $label }} @endif</li>
                @endforeach
            </ul>
        </section>

        <section class="card space-y-3 p-5 text-sm">
            <h2 class="panel-title">Agency badges</h2>
            <p class="text-mist">A badge from a local agency shows travellers that somebody they can trust stands behind you. It also moves your tours up in the recommendations.</p>
            @if (! $profile->exists)
                <p class="text-mist">Save your profile first.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($agencies as $agency)
                        @php $application = $applications[$agency->id] ?? null; @endphp
                        <li class="space-y-1 py-2">
                            <p><span class="font-semibold">{{ $agency->name }}</span> <span class="text-mist">{{ $agency->city ? '· '.$agency->city->name : '' }}</span>
                                @if ($badges->has($agency->id)) <span class="chip chip-good">✔ badge</span>
                                @elseif ($application?->status === 'pending') <span class="chip chip-wait">waiting for an answer</span>
                                @elseif ($application?->status === 'rejected') <span class="chip chip-warn">declined</span> @endif</p>
                            @if (! $badges->has($agency->id) && $application?->status !== 'pending')
                                <form method="POST" action="{{ route('guide.badges.apply', $agency) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    <input class="input flex-1" name="message" maxlength="500" placeholder="A short message (optional)" aria-label="Message to {{ $agency->name }}">
                                    <button class="btn">{{ $application ? 'Ask again' : 'Ask for the badge' }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    </div>
</x-layout>
