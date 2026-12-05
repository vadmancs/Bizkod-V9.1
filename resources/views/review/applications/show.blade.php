@use('App\Enums\VerificationStatus')
@use('App\Models\GuideVerification')
<x-layout :title="$guide->name">
    @php
        $status = $verification->status;
        $open = in_array($status, [VerificationStatus::DocumentsUploaded, VerificationStatus::CallBooked], true);
        $checks = $verification->automaticChecks();
        $call = $verification->call;
    @endphp
    <x-review-nav />

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-4">
            <section class="card space-y-3 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <a class="text-sm link" href="{{ route('review.applications.index') }}">← Applications</a>
                        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">{{ $guide->name }}</h1>
                        <p class="text-mist">{{ '@'.$guide->username }} · {{ $guide->email }} · {{ $guide->phone }}</p>
                    </div>
                    <span @class(['chip text-sm', 'chip-'.$status->tone()])>{{ $status->label() }}</span>
                </div>
                <dl class="grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
                    <div><dt class="font-semibold text-mist">Guide ID card number</dt><dd class="text-base">{{ $verification->licence_number ?? '–' }}</dd></div>
                    <div><dt class="font-semibold text-mist">Card valid until</dt><dd class="text-base">{{ $verification->licence_expires_at?->format('j F Y') ?? '–' }}</dd></div>
                    <div><dt class="font-semibold text-mist">City</dt><dd class="text-base">{{ $verification->city?->name ?? '–' }} @if ($verification->localCity) <span class="text-sm text-mist">· local licence: {{ $verification->localCity->name }}</span> @endif</dd></div>
                    <div><dt class="font-semibold text-mist">Languages</dt><dd class="text-base">{{ implode(', ', $verification->languages ?? []) ?: '–' }}</dd></div>
                </dl>
                @if ($call)
                    <p class="rounded-xl bg-raised p-3 text-sm">Video call: <span class="font-bold">{{ $call->starts_at->format('l j F Y, H:i') }}</span> with {{ $call->host->name }}
                        <a class="btn btn-primary ml-2" href="{{ $call->link() }}" target="_blank" rel="noopener noreferrer">🎥 Join call</a></p>
                @endif
                @if ($verification->rejection_reason)
                    <p class="rounded-xl bg-rose-500/10 p-3 text-sm text-rose-300">Rejected: “{{ $verification->rejection_reason }}”</p>
                @endif
                @if ($status === VerificationStatus::NeedsResubmission)
                    <p class="rounded-xl bg-amber-400/10 p-3 text-sm text-amber-200">Waiting for a new photo of {{ GuideVerification::DOCUMENTS[$verification->resubmit_document] ?? '?' }}: “{{ $verification->resubmit_message }}”</p>
                @endif
            </section>

            <section class="card space-y-3 p-6">
                <h2 class="panel-title">Uploaded photos</h2>
                @if ($links->isEmpty())
                    <p class="text-sm text-mist">
                        @if (in_array($status, [VerificationStatus::Verified, VerificationStatus::Rejected, VerificationStatus::Suspended, VerificationStatus::LicenceExpired], true))
                            The photos were deleted after the decision (data minimisation). The result, the card number and the expiry date are kept.
                        @else Nothing uploaded yet. @endif
                    </p>
                @else
                    <p class="text-sm text-mist">Click a photo to open it in full size. The links work for {{ config('verification.document_link_minutes') }} minutes.</p>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach (GuideVerification::DOCUMENTS as $key => $label)
                            <figure class="space-y-1">
                                @if ($links->has($key))
                                    <a href="{{ $links[$key] }}" target="_blank" rel="noopener"><img class="doc-photo" src="{{ $links[$key] }}" alt="{{ $label }}"></a>
                                @else
                                    <div class="doc-photo flex items-center justify-center text-sm text-mist/70">missing</div>
                                @endif
                                <figcaption class="text-xs font-semibold text-mist">{{ $label }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="panel-title">Checks</h2>
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <p class="mb-1 text-sm font-semibold text-mist">Automatic</p>
                        <ul class="space-y-1 text-sm">
                            @foreach ($checks as $label => $ok)
                                <li><span @class(['font-bold', $ok ? 'text-sun' : 'text-rose-300'])>{{ $ok ? '✓' : '✗' }}</span> {{ $label }}</li>
                            @endforeach
                            <li><span class="font-bold text-mist">{{ $verification->ministry_consent ? '✓' : '–' }}</span> Consent to the check with the Ministry: {{ $verification->ministry_consent ? 'yes' : 'no' }}</li>
                        </ul>
                    </div>
                    <form method="POST" action="{{ route('review.applications.save', $verification) }}" class="space-y-2">
                        @csrf @method('PUT')
                        <p class="text-sm font-semibold text-mist">During the video call (tick by hand)</p>
                        @foreach (GuideVerification::CHECKLIST as $key => $label)
                            <label class="flex items-start gap-2 text-sm">
                                <input type="hidden" name="checklist[{{ $key }}]" value="0">
                                <input class="check mt-0.5" type="checkbox" name="checklist[{{ $key }}]" value="1" @checked($verification->checklist[$key] ?? false) @disabled(! $open)> {{ $label }}
                            </label>
                        @endforeach
                        <label class="label mt-2" for="notes">Internal notes</label>
                        <textarea class="input" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $verification->notes) }}</textarea>
                        <button class="btn">Save checks and notes</button>
                    </form>
                </div>
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="panel-title">Decision</h2>
                @if ($open)
                    <div class="grid gap-4 xl:grid-cols-3">
                        <form method="POST" action="{{ route('review.applications.approve', $verification) }}" class="space-y-2 rounded-xl border border-sun/40 p-4">
                            @csrf
                            <p class="font-bold">Approve</p>
                            <p class="text-sm text-mist">Needs all automatic checks and all four saved ticks. Tours go live, the photos are deleted, the guide gets a message.</p>
                            <button class="btn btn-primary" @disabled(in_array(false, $checks, true) || ! $verification->checklistComplete())>✓ Approve</button>
                        </form>
                        <form method="POST" action="{{ route('review.applications.ask', $verification) }}" class="space-y-2 rounded-xl border border-line p-4">
                            @csrf
                            <p class="font-bold">Ask for a new photo</p>
                            <select class="input" name="document" required aria-label="Which document">
                                @foreach (GuideVerification::DOCUMENTS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input class="input" name="message" maxlength="500" minlength="5" placeholder="What is wrong with it?" required aria-label="Message to the guide">
                            <button class="btn">Ask</button>
                        </form>
                        <form method="POST" action="{{ route('review.applications.reject', $verification) }}" class="space-y-2 rounded-xl border border-rose-400/40 p-4">
                            @csrf
                            <p class="font-bold">Reject</p>
                            <textarea class="input" name="reason" rows="2" maxlength="500" minlength="5" placeholder="Reason (the guide sees it)" required aria-label="Reason"></textarea>
                            <button class="btn btn-danger">Reject</button>
                        </form>
                    </div>
                @elseif ($status === VerificationStatus::NeedsResubmission)
                    <form method="POST" action="{{ route('review.applications.reject', $verification) }}" class="max-w-xl space-y-2">
                        @csrf
                        <p class="text-sm text-mist">Waiting for the guide. If nothing comes, you can reject.</p>
                        <textarea class="input" name="reason" rows="2" maxlength="500" minlength="5" placeholder="Reason (the guide sees it)" required aria-label="Reason"></textarea>
                        <button class="btn btn-danger">Reject</button>
                    </form>
                @elseif ($status === VerificationStatus::Verified)
                    <p class="text-sm text-mist">Approved by {{ $verification->decider?->name ?? '–' }} on {{ $verification->decided_at?->format('j F Y, H:i') }}.
                        @if ($verification->ministry_confirmed_at) <span class="chip chip-good">Confirmed by the Ministry</span> @endif</p>
                    <div class="grid gap-4 xl:grid-cols-2">
                        @unless ($verification->ministry_confirmed_at)
                            <form method="POST" action="{{ route('review.applications.ministry', $verification) }}" class="space-y-2 rounded-xl border border-line p-4">
                                @csrf
                                <p class="font-bold">Mark “Confirmed by the Ministry”</p>
                                <p class="text-sm text-mist">Only possible because the guide gave consent to send name and card number to the Ministry.</p>
                                <button class="btn" @disabled(! $verification->ministry_consent)>Mark as confirmed</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('review.applications.suspend', $verification) }}" class="space-y-2 rounded-xl border border-rose-400/40 p-4">
                            @csrf
                            <p class="font-bold">Suspend</p>
                            <input class="input" name="reason" maxlength="500" minlength="5" placeholder="Reason" required aria-label="Reason">
                            <button class="btn btn-danger">Suspend and hide tours</button>
                        </form>
                    </div>
                @elseif ($status === VerificationStatus::Suspended)
                    <form method="POST" action="{{ route('review.applications.reinstate', $verification) }}" class="max-w-xl space-y-2">
                        @csrf
                        <p class="text-sm text-mist">The guide's tours are hidden. After the review you can make the account active again.</p>
                        <input class="input" name="note" maxlength="500" placeholder="Note (optional)" aria-label="Note">
                        <button class="btn btn-primary">Reinstate</button>
                    </form>
                @else
                    <p class="text-sm text-mist">Nothing to decide in this status.</p>
                @endif
            </section>
        </div>

        <aside class="card p-5">
            <h2 class="panel-title">Audit log</h2>
            <ol class="mt-3 space-y-3 border-l-2 border-line pl-4 text-sm">
                @foreach ($audit as $entry)
                    <li>
                        <p class="font-semibold">{{ Str::of($entry->action)->replace('_', ' ')->ucfirst() }}</p>
                        <p class="text-mist">{{ $entry->created_at->format('j M Y, H:i') }} · {{ $entry->actor?->name ?? 'system' }}
                            @if ($entry->old_status !== $entry->new_status) · {{ $entry->old_status ?? '–' }} → {{ $entry->new_status }} @endif</p>
                        @if ($entry->note) <p class="text-mist">{{ $entry->note }}</p> @endif
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</x-layout>
