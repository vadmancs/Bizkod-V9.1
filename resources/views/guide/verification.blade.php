@use('App\Enums\VerificationStatus')
@use('App\Models\GuideVerification')
<x-layout title="Guide verification">
    @php
        $emailDone = $user->email_verified_at !== null;
        $phoneDone = $user->phone_verified_at !== null;
        $call = $verification->call;
        $step = match ($status) {
            VerificationStatus::Registered => 2,
            VerificationStatus::ContactVerified, VerificationStatus::NeedsResubmission, VerificationStatus::LicenceExpired => 3,
            VerificationStatus::DocumentsUploaded => 4,
            default => 5,
        };
        $steps = [1 => 'Account', 2 => 'E-mail and phone', 3 => 'Documents', 4 => 'Video call', 5 => 'Decision'];
        $needsDocs = in_array($status, [VerificationStatus::ContactVerified, VerificationStatus::NeedsResubmission, VerificationStatus::LicenceExpired], true);
        $resubmitting = $status === VerificationStatus::NeedsResubmission;
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Guide verification</h1>
            <p class="text-mist">Only licensed guides can offer tours. These steps take a few minutes plus one short video call.</p>
        </div>
        <span @class(['chip text-sm', 'chip-'.$status->tone()])>{{ $status->label() }}</span>
    </div>

    <ol class="mb-6 grid gap-2 sm:grid-cols-5">
        @foreach ($steps as $n => $label)
            <li @class(['card flex items-center gap-2 p-3 text-sm font-semibold', 'border-sun bg-sun/10' => $n === $step, 'text-mist/70' => $n > $step])>
                <span class="step-number">{{ $n < $step || $status === VerificationStatus::Verified ? '✓' : $n }}</span> {{ $label }}
            </li>
        @endforeach
    </ol>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-4">
            {{-- ───────── Step 2: e-mail and phone ───────── --}}
            @if ($status === VerificationStatus::Registered)
                <section class="card space-y-5 p-6">
                    <h2 class="panel-title">Confirm your e-mail address and phone number</h2>
                    <div class="grid gap-5 xl:grid-cols-2">
                        <div class="space-y-2">
                            <p class="font-semibold">E-mail @if ($emailDone) <span class="chip chip-good">✔ confirmed</span> @endif</p>
                            @unless ($emailDone)
                                <p class="text-sm text-mist">We sent a link to <span class="font-semibold">{{ $user->email }}</span>. Open it to confirm.</p>
                                <div class="flex flex-wrap gap-2">
                                    <a class="btn btn-primary" href="{{ route('messages') }}">Open my notifications</a>
                                    <form method="POST" action="{{ route('guide.verification.email.resend') }}">@csrf <button class="btn">Send the link again</button></form>
                                </div>
                                <p class="text-xs text-mist">Demo: no real e-mail is sent. The link is under “Notifications”.</p>
                            @endunless
                        </div>
                        <div class="space-y-2">
                            <p class="font-semibold">Phone @if ($phoneDone) <span class="chip chip-good">✔ confirmed</span> @endif</p>
                            @unless ($phoneDone)
                                <p class="text-sm text-mist">We send a 6-digit code by SMS to <span class="font-semibold">{{ $user->phone }}</span>.</p>
                                @if (session('demo_code'))
                                    <p class="rounded-xl border border-dashed border-amber-400/40 bg-amber-400/10 p-3 text-sm text-amber-200"><span class="font-bold">Demo mode.</span> There is no SMS provider. Your code is <span class="font-mono text-lg font-black">{{ session('demo_code') }}</span></p>
                                @endif
                                <form method="POST" action="{{ route('guide.verification.phone.send') }}">@csrf
                                    <button class="btn">{{ $verification->phone_code_sent_at ? 'Send a new code' : 'Send me the code' }}</button>
                                    @if ($verification->phone_code_sent_at) <span class="text-xs text-mist">possible {{ config('verification.phone_resend_seconds') }} seconds after the last one</span> @endif
                                </form>
                                @if ($verification->phone_code_sent_at)
                                    <form method="POST" action="{{ route('guide.verification.phone.confirm') }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <div>
                                            <label class="label" for="code">Code from the SMS</label>
                                            <input class="input max-w-40 text-center text-xl tracking-[0.3em]" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                                        </div>
                                        <button class="btn btn-primary">Confirm</button>
                                    </form>
                                @endif
                            @endunless
                        </div>
                    </div>
                </section>
            @endif

            {{-- ───────── Step 3: documents ───────── --}}
            @if ($needsDocs)
                <section class="card space-y-4 p-6">
                    <h2 class="panel-title">{{ $resubmitting ? 'Please upload one photo again' : ($status === VerificationStatus::LicenceExpired ? 'Upload your new guide ID card' : 'Your documents') }}</h2>
                    @if ($resubmitting)
                        <p class="rounded-xl bg-amber-400/10 p-3 text-sm text-amber-200">We need a new photo of <span class="font-bold">{{ GuideVerification::DOCUMENTS[$verification->resubmit_document] ?? 'a document' }}</span>: “{{ $verification->resubmit_message }}”</p>
                    @elseif ($status === VerificationStatus::LicenceExpired)
                        <p class="rounded-xl bg-rose-500/10 p-3 text-sm text-rose-300">Your guide ID card expired on {{ $verification->licence_expires_at?->format('j F Y') }}. Your tours are hidden until the new card is confirmed in a short video call.</p>
                    @endif
                    <form method="POST" action="{{ route('guide.verification.documents') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach (GuideVerification::DOCUMENTS as $key => $label)
                                @continue($resubmitting && $key !== $verification->resubmit_document)
                                <div>
                                    <label class="label" for="{{ $key }}">{{ $label }} @if ($verification->hasDocument($key) && ! $resubmitting) <span class="chip chip-good">✔ uploaded</span> @endif</label>
                                    <input class="input" id="{{ $key }}" type="file" name="{{ $key }}" accept="image/jpeg,image/png,image/heic,.heic" @required($resubmitting || ! $verification->hasDocument($key))>
                                </div>
                            @endforeach
                        </div>
                        <p class="text-xs text-mist">JPG, PNG or HEIC, at most 10 MB each. The photos are stored encrypted, seen only by the reviewer, and deleted as soon as your application is decided.</p>

                        @unless ($resubmitting)
                            <div class="grid gap-4 border-t border-line pt-4 sm:grid-cols-2 xl:grid-cols-3">
                                <div>
                                    <label class="label" for="licence_number">Guide ID card number</label>
                                    <input class="input" id="licence_number" name="licence_number" value="{{ old('licence_number', $status === VerificationStatus::LicenceExpired ? '' : $verification->licence_number) }}" maxlength="40" required>
                                </div>
                                <div>
                                    <label class="label" for="licence_expires_at">Card expiry date</label>
                                    <input class="input" id="licence_expires_at" type="date" name="licence_expires_at" min="{{ today()->addDay()->toDateString() }}" value="{{ old('licence_expires_at', $verification->licence_expires_at?->isFuture() ? $verification->licence_expires_at->toDateString() : '') }}" required>
                                </div>
                                <div>
                                    <label class="label" for="city_id">City where you guide</label>
                                    <select class="input" id="city_id" name="city_id" required>
                                        @foreach ($regions as $region)
                                            <optgroup label="{{ $region->name }}">
                                                @foreach ($region->cities as $city)
                                                    <option value="{{ $city->id }}" @selected(old('city_id', $verification->city_id) == $city->id)>{{ $city->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <fieldset>
                                <legend class="label">Languages you guide in</legend>
                                <div class="flex flex-wrap gap-3">
                                    @foreach ($languages as $language)
                                        <label class="flex items-center gap-1.5 text-sm"><input class="check" type="checkbox" name="languages[]" value="{{ $language }}" @checked(in_array($language, old('languages', $verification->languages ?? [])))> {{ $language }}</label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="label" for="is_local_guide">Do you have a separate local guide licence?</label>
                                    <select class="input" id="is_local_guide" name="is_local_guide">
                                        <option value="0" @selected(! old('is_local_guide', $verification->local_city_id))>No</option>
                                        <option value="1" @selected(old('is_local_guide', $verification->local_city_id))>Yes</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="label" for="local_city_id">If yes: for which city?</label>
                                    <select class="input" id="local_city_id" name="local_city_id">
                                        <option value="">–</option>
                                        @foreach ($regions as $region)
                                            @foreach ($region->cities as $city)
                                                <option value="{{ $city->id }}" @selected(old('local_city_id', $verification->local_city_id) == $city->id)>{{ $city->name }}</option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endunless
                        <button class="btn btn-primary">{{ $resubmitting ? 'Upload the photo' : 'Save documents and continue' }}</button>
                    </form>
                </section>
            @endif

            {{-- ───────── Step 4: pick a call slot (also to move a booked call) ───────── --}}
            @if ($status === VerificationStatus::DocumentsUploaded || ($status === VerificationStatus::CallBooked && $call?->canReschedule() && $day !== null))
                <section class="card space-y-4 p-6" id="call">
                    <h2 class="panel-title">{{ $call ? 'Move your video call' : 'Book your 5-minute video call' }}</h2>
                    <p class="text-sm text-mist">It has to be a video call: the reviewer needs to see your face and your physical guide ID card. Pick a day, then one time.</p>
                    @if ($slots->isEmpty())
                        <p class="rounded-xl bg-amber-400/10 p-3 text-sm text-amber-200">There are no free times in the next {{ config('verification.call_days_ahead') }} days. Please look again tomorrow.</p>
                    @else
                        @php $chosenDay = $slots->has($day) ? $day : $slots->keys()->first(); @endphp
                        <div class="flex flex-wrap gap-2">
                            @foreach ($slots->keys() as $date)
                                <a href="{{ route('guide.verification.show', ['day' => $date]) }}#call" @class(['btn', 'btn-primary' => $date === $chosenDay])>{{ \Illuminate\Support\Carbon::parse($date)->format('D j M') }}</a>
                            @endforeach
                        </div>
                        <form method="POST" action="{{ route('guide.verification.call') }}" class="space-y-3">
                            @csrf
                            <div class="grid max-h-72 grid-cols-4 gap-2 overflow-y-auto sm:grid-cols-6 xl:grid-cols-10">
                                @foreach ($slots[$chosenDay] as $slot)
                                    <label class="cursor-pointer rounded-lg border border-line px-2 py-1.5 text-center text-sm font-semibold has-checked:border-sun has-checked:bg-sun has-checked:text-night">
                                        <input class="sr-only" type="radio" name="slot" value="{{ $slot['starts_at']->format('Y-m-d H:i') }}" required> {{ $slot['starts_at']->format('H:i') }}
                                    </label>
                                @endforeach
                            </div>
                            <button class="btn btn-primary">{{ $call ? 'Move my call to this time' : 'Book this time' }}</button>
                        </form>
                    @endif
                </section>
            @endif

            {{-- ───────── Waiting, and the outcome ───────── --}}
            @if ($status === VerificationStatus::CallBooked)
                <section class="card space-y-3 p-6">
                    <h2 class="panel-title">Waiting for verification</h2>
                    @if ($call)
                        <p class="text-paper/85">Your video call: <span class="font-bold">{{ $call->starts_at->format('l j F Y') }} at {{ $call->starts_at->format('H:i') }}</span> with {{ $call->host->name }}.</p>
                        <p class="text-sm text-mist">Have your personal ID and your guide ID card (legitimacija) with you. We remind you one hour before.</p>
                        <div class="flex flex-wrap gap-2">
                            <a class="btn btn-primary" href="{{ $call->link() }}" target="_blank" rel="noopener noreferrer">🎥 Join the video call</a>
                            @if ($call->canReschedule())
                                <a class="btn" href="{{ route('guide.verification.show', ['day' => $slots->keys()->first() ?? today()->toDateString()]) }}#call">Move the call</a>
                            @else
                                <span class="self-center text-xs text-mist">The call can be moved until {{ config('verification.reschedule_hours') }} hours before it starts.</span>
                            @endif
                        </div>
                    @else
                        <p class="text-sm text-mist">Your new photo is with the reviewer. You will get a message with the decision.</p>
                    @endif
                    <p class="border-t border-line pt-3 text-sm text-mist">While you wait you can already prepare your <a class="link" href="{{ route('guide.profile.edit') }}">profile</a> and your <a class="link" href="{{ route('guide.tours.index') }}">tours</a>. They stay hidden until you are verified.</p>
                </section>
            @elseif ($status === VerificationStatus::Verified)
                <section class="card space-y-3 border-sun/40 bg-sun/10 p-6">
                    <h2 class="panel-title text-sun">✔ You're verified – your tours are live</h2>
                    <p class="text-sm text-sun">Confirmed on {{ $verification->decided_at?->format('j F Y') }}. Guide ID card {{ $verification->licence_number }}, valid until {{ $verification->licence_expires_at?->format('j F Y') }}.
                        @if ($verification->ministry_confirmed_at) <span class="chip chip-good">Confirmed by the Ministry</span> @endif</p>
                    <p class="text-sm text-sun">Your ID photos were deleted after the decision. We remind you 60 and 14 days before the card expires.</p>
                    <a class="btn btn-primary" href="{{ route('guide.calendar') }}">Open my calendar</a>
                </section>
            @elseif ($status === VerificationStatus::Rejected)
                <section class="card space-y-2 border-rose-400/40 bg-rose-500/10 p-6">
                    <h2 class="panel-title text-rose-300">Your application was not approved</h2>
                    <p class="text-sm text-rose-300">Reason: “{{ $verification->rejection_reason }}”</p>
                    <p class="text-sm text-rose-300">Your ID photos were deleted. If you think this is a mistake, write to support@example.com.</p>
                </section>
            @elseif ($status === VerificationStatus::Suspended)
                <section class="card space-y-2 border-rose-400/40 bg-rose-500/10 p-6">
                    <h2 class="panel-title text-rose-300">Your account is suspended</h2>
                    <p class="text-sm text-rose-300">Your tours are hidden while our team looks at a report. You will get a message with the result.</p>
                </section>
            @endif
        </div>

        <aside class="card space-y-3 p-5 text-sm">
            <h2 class="panel-title">Your data</h2>
            <dl class="space-y-1">
                <div class="flex justify-between gap-3"><dt class="text-mist">Legal name</dt><dd class="font-semibold">{{ $user->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-mist">Username</dt><dd class="font-semibold">{{ $user->username }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-mist">E-mail</dt><dd class="font-semibold">{{ $user->email }} {{ $emailDone ? '✔' : '' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-mist">Phone</dt><dd class="font-semibold">{{ $user->phone }} {{ $phoneDone ? '✔' : '' }}</dd></div>
                @if ($verification->city)
                    <div class="flex justify-between gap-3"><dt class="text-mist">City</dt><dd class="font-semibold">{{ $verification->city->name }}</dd></div>
                @endif
            </dl>
            <p class="border-t border-line pt-3 text-mist">There is no public register of guide licences in Serbia, so we check your declaration, your documents and a short video call.</p>
            <a class="link" href="{{ route('messages') }}">My notifications →</a>
        </aside>
    </div>
</x-layout>
