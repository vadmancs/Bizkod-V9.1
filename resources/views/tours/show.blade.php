<x-layout :title="$tour->title">
    @php $profile = $tour->guide->guideProfile; @endphp
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <article class="space-y-6">
            <div class="photo-cover h-56 rounded-2xl sm:h-72" aria-hidden="true"><img src="{{ $tour->city->photoUrl() }}" alt=""></div>

            <div>
                <div class="flex flex-wrap gap-2">
                    <span class="chip">{{ $tour->type->label() }}</span>
                    @if (! $tour->isPublished()) <span class="chip bg-amber-400/10 text-amber-200">Draft – only you can see this</span> @endif
                    @if ($tour->agency) <span class="chip">Offered by {{ $tour->agency->name }}</span> @endif
                </div>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $tour->title }}</h1>
                <p class="mt-1 text-mist">{{ $tour->city->name }}, {{ $tour->city->country->name }} · {{ $tour->durationLabel() }} · up to {{ $tour->max_group_size }} people · {{ implode(', ', $tour->languages) }}</p>
                <div class="mt-3 flex flex-wrap gap-1">
                    @foreach ($tour->tags as $tag)
                        <span class="chip">{{ $tag->emoji }} {{ $tag->name }}</span>
                    @endforeach
                </div>
            </div>

            <p class="text-lg leading-relaxed text-paper">{{ $tour->description }}</p>

            @if ($tour->stops->isNotEmpty())
                <section>
                    <h2 class="mb-2 text-xl font-bold">Tour plan</h2>
                    <ol class="space-y-2">
                        @foreach ($tour->stops as $stop)
                            <li class="card flex items-start gap-3 p-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-sun text-sm font-bold text-night">{{ $loop->iteration }}</span>
                                <div>
                                    <a class="font-semibold text-sun underline" href="{{ route('places.show', $stop) }}">{{ $stop->name }}</a>
                                    <p class="text-sm text-mist">{{ Str::limit($stop->description, 120) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <section class="card p-4">
                <h2 class="mb-2 text-xl font-bold">Your guide</h2>
                <a href="{{ route('guides.show', $tour->guide) }}" class="flex gap-4">
                    <div class="cover-{{ $tour->guide->id % 6 }} flex size-14 shrink-0 items-center justify-center rounded-full text-xl font-extrabold text-white">{{ mb_substr($tour->guide->name, 0, 1) }}</div>
                    <div>
                        <p class="font-bold text-sun underline">{{ $tour->guide->name }}</p>
                        <p class="text-sm text-mist">{{ $profile?->headline }}</p>
                        @if ($profile)
                            <p class="text-sm text-mist">★ {{ number_format($profile->rating_avg, 1) }} ({{ $profile->rating_count }} reviews) · {{ $profile->years_experience }} years guiding</p>
                        @endif
                    </div>
                </a>
                @foreach ($tour->guide->badges as $badge)
                    <span class="chip chip-verified mt-3">✔ Approved by {{ $badge->agency->name }}</span>
                @endforeach
            </section>

            @if ($similar->isNotEmpty())
                <section>
                    <h2 class="mb-2 text-xl font-bold">You might also like</h2>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($similar as $other)
                            <x-tour-card :tour="$other" />
                        @endforeach
                    </div>
                </section>
            @endif
        </article>

        {{-- Booking box --}}
        <aside class="card h-fit space-y-4 p-5 lg:sticky lg:top-20">
            <p class="text-2xl font-extrabold">{{ $tour->priceLabel() }}</p>

            @guest
                <p class="text-sm text-mist">Log in as a traveller to book this tour with {{ Str::before($tour->guide->name, ' ') }}.</p>
                <a href="{{ route('login') }}" class="btn btn-primary w-full">Log in to book</a>
            @else
                @can('book', $tour)
                    <form method="GET" action="{{ route('bookings.checkout', $tour) }}" class="space-y-3">
                        @if ($tour->isGroup())
                            <fieldset>
                                <legend class="label">Choose a date</legend>
                                <div class="space-y-2">
                                    @forelse ($slots as $slot)
                                        <label class="card flex cursor-pointer items-center gap-3 p-3 text-sm has-checked:border-sun has-checked:bg-sun/10">
                                            <input class="check" type="radio" name="tour_slot_id" value="{{ $slot->id }}" required @checked(old('tour_slot_id') == $slot->id)>
                                            <span class="font-semibold">{{ $slot->starts_at->format('D j M, H:i') }}</span>
                                            <span class="ml-auto text-mist">{{ $slot->remaining() }} left</span>
                                        </label>
                                    @empty
                                        <p class="text-sm text-mist">No upcoming dates right now.</p>
                                    @endforelse
                                </div>
                            </fieldset>
                        @else
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="label" for="date">Day</label>
                                    <input class="input" id="date" type="date" name="date" min="{{ today()->addDay()->toDateString() }}" max="{{ today()->addDays(config('booking.max_days_ahead'))->toDateString() }}" value="{{ old('date') }}" required>
                                </div>
                                <div>
                                    <label class="label" for="time">Start time</label>
                                    <input class="input" id="time" type="time" name="time" value="{{ old('time', '10:00') }}" required>
                                </div>
                            </div>
                        @endif
                        <div>
                            <label class="label" for="people">People</label>
                            <input class="input" id="people" type="number" name="people" min="1" max="{{ $tour->max_group_size }}" value="{{ old('people', 2) }}" required>
                        </div>
                        <div>
                            <label class="label" for="note">Message to the guide <span class="font-normal text-mist">(optional)</span></label>
                            <textarea class="input" id="note" name="note" rows="2" maxlength="500" placeholder="Allergies, wishes, questions…">{{ old('note') }}</textarea>
                        </div>
                        <button class="btn btn-primary w-full" @disabled($tour->isGroup() && $slots->isEmpty())>Continue to price and payment</button>
                        <p class="text-xs text-mist">Booked at once – no waiting for an answer. A {{ config('booking.service_fee_rate') * 100 }}% service fee is added. Your payment is held safely until the tour has taken place.</p>
                    </form>
                @else
                    <p class="text-sm text-mist">Booking is available for traveller accounts.</p>
                    @can('update', $tour)
                        <a href="{{ route('guide.tours.edit', $tour) }}" class="btn w-full">Edit this tour</a>
                    @endcan
                @endcan
            @endguest
        </aside>
    </div>
</x-layout>
