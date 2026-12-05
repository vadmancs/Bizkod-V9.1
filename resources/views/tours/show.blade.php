<x-layout :title="$tour->title">
    @php $profile = $tour->guide->guideProfile; @endphp
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <article class="space-y-6">
            <div class="photo-cover h-56 rounded-2xl sm:h-72" aria-hidden="true"><img src="{{ $tour->photoUrl() }}" alt=""></div>

            <div>
                <div class="flex flex-wrap gap-2">
                    <span class="chip">{{ $tour->type->label() }}</span>
                    @if (! $tour->isPublished()) <span class="chip bg-amber-400/10 text-amber-200">Draft – only you can see this</span> @endif
                    @if ($tour->agency) <span class="chip">Offered by {{ $tour->agency->name }}</span> @endif
                </div>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $tour->title }}</h1>
                <p class="mt-1 text-mist">{{ $tour->city->label() }} · {{ $tour->durationLabel() }} · up to {{ $tour->max_adults }} {{ Str::plural('adult', $tour->max_adults) }}{{ $tour->max_children > 0 ? ' and '.$tour->max_children.' '.Str::plural('child', $tour->max_children) : ' · adults only' }} · {{ implode(', ', $tour->languages) }}</p>
                <div class="mt-3 flex flex-wrap gap-1">
                    @foreach ($tour->tags as $tag)
                        <span class="chip">{{ $tag->emoji }} {{ $tag->name }}</span>
                    @endforeach
                </div>
            </div>

            <p class="text-lg leading-relaxed text-paper">{{ $tour->description }}</p>

            @if ($tour->included || $tour->not_included)
                <section class="grid gap-4 sm:grid-cols-2">
                    @if ($tour->included)
                        <div class="card p-4"><h2 class="mb-1 font-bold">✔ Included</h2><p class="whitespace-pre-line text-sm text-paper/85">{{ $tour->included }}</p></div>
                    @endif
                    @if ($tour->not_included)
                        <div class="card p-4"><h2 class="mb-1 font-bold">✘ Not included</h2><p class="whitespace-pre-line text-sm text-paper/85">{{ $tour->not_included }}</p></div>
                    @endif
                </section>
            @endif

            @if ($tour->stops->isNotEmpty())
                <section>
                    <h2 class="mb-2 text-xl font-bold">Tour plan</h2>
                    <ol class="space-y-2">
                        @foreach ($tour->stops as $stop)
                            <li class="card flex items-center gap-3 p-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-sun text-sm font-bold text-night">{{ $loop->iteration }}</span>
                                <img class="thumb" src="{{ $stop->photoUrl() }}" alt="" loading="lazy">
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
                            <p class="text-sm"><x-rating :average="$profile->rating_avg" :count="$profile->rating_count" /> <span class="text-mist">· {{ $profile->years_experience }} years guiding</span></p>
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

            @if ($reviews->isNotEmpty())
                <section>
                    <h2 class="mb-1 text-xl font-bold">What travellers said <x-rating class="ml-2 text-base font-normal" :average="$reviewStats->average" :count="(int) $reviewStats->n" /></h2>
                    <p class="mb-3 text-sm text-mist">Only travellers who really went on this tour can write a review.</p>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($reviews as $review)
                            <x-review :review="$review" />
                        @endforeach
                    </div>
                </section>
            @endif
        </article>

        {{-- Booking box --}}
        <aside class="card h-fit space-y-4 p-5 lg:sticky lg:top-20">
            <div>
                <p class="text-2xl font-extrabold">{{ $tour->priceLabel() }}</p>
                <p class="text-sm text-mist">
                    @if ($tour->max_children > 0) Children ({{ config('booking.child_ages') }}) {{ \App\Support\Money::format(\App\Support\Pricing::childPrice($tour->price_cents)) }} · @endif
                    babies ({{ config('booking.baby_ages') }}) free
                </p>
            </div>

            @guest
                <p class="text-sm text-mist">Log in as a traveller to book this tour with {{ Str::before($tour->guide->name, ' ') }}.</p>
                <a href="{{ route('login') }}" class="btn btn-primary w-full">Log in to book</a>
            @else
                @can('book', $tour)
                    <form method="POST" action="{{ route('chats.start', $tour->guide) }}">
                        @csrf
                        <input type="hidden" name="tour" value="{{ $tour->id }}">
                        <button class="btn w-full">💬 Ask {{ Str::before($tour->guide->name, ' ') }} a question</button>
                    </form>
                    <form method="GET" action="{{ route('bookings.checkout', $tour) }}" class="space-y-3 border-t border-line pt-4">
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
                            <p class="text-xs text-mist">
                                @if ($hours->isEmpty())
                                    {{ Str::before($tour->guide->name, ' ') }} has not set working hours yet, so this tour cannot be booked right now.
                                @else
                                    {{ Str::before($tour->guide->name, ' ') }} guides: {{ $hours->map(fn ($h) => ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$h->weekday].' '.$h->starts.'–'.$h->ends)->implode(' · ') }}
                                @endif
                            </p>
                        @endif
                        <fieldset>
                            <legend class="label">Who is coming?</legend>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="text-xs font-semibold text-mist" for="adults">Adults</label>
                                    <input class="input" id="adults" type="number" name="adults" min="1" max="{{ $tour->max_adults }}" value="{{ old('adults', min(2, $tour->max_adults)) }}" required>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-mist" for="children">Children <span class="font-normal">−{{ config('booking.child_discount') * 100 }}%</span></label>
                                    <input class="input" id="children" type="number" name="children" min="0" max="{{ $tour->max_children }}" value="{{ old('children', 0) }}" @disabled($tour->max_children === 0)>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-mist" for="babies">Babies <span class="font-normal">free</span></label>
                                    <input class="input" id="babies" type="number" name="babies" min="0" max="{{ config('booking.max_babies') }}" value="{{ old('babies', 0) }}">
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-mist">
                                This tour takes up to {{ $tour->max_adults }} {{ Str::plural('adult', $tour->max_adults) }}{{ $tour->max_children > 0 ? ' and '.$tour->max_children.' '.Str::plural('child', $tour->max_children).'.' : '. It is for adults only.' }}
                                @if ($tour->isGroup()) On a group date the limit counts for everybody who booked that date. @endif
                            </p>
                        </fieldset>
                        <div>
                            <label class="label" for="note">Message to the guide <span class="font-normal text-mist">(optional)</span></label>
                            <textarea class="input" id="note" name="note" rows="2" maxlength="500" placeholder="Allergies, wishes, questions…">{{ old('note') }}</textarea>
                        </div>
                        <button class="btn btn-primary w-full" @disabled($tour->isGroup() && $slots->isEmpty())>Continue to the price</button>
                        <p class="text-xs text-mist">Booked at once – no waiting for an answer. No booking fee. Nothing is charged now: the price is reserved on your card and charged only when the tour is done.</p>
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
