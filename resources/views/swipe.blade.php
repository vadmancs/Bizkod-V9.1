<x-layout title="Swipe">
    @if (! auth()->user()->personalization_consent)
        <div class="card space-y-3 p-6">
            <h1 class="text-2xl font-extrabold tracking-tight">Swiping needs personalisation to be switched on</h1>
            <p class="text-stone-600">We would store your swipes to learn what you like. You can erase them at any time under “My data”.</p>
            <form method="POST" action="{{ route('privacy.consent') }}">
                @csrf @method('PUT')
                <input type="hidden" name="personalization_consent" value="1">
                <button class="btn btn-primary">Switch on and start swiping</button>
            </form>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_26rem_minmax(0,1fr)]">
            <section class="lg:pt-10">
                <h1 class="text-3xl font-extrabold tracking-tight">Would you enjoy this?</h1>
                <p class="mt-2 text-stone-600">Swipe right if it sounds good, left if not. Every swipe improves your suggestions.</p>
                <ul class="mt-4 hidden space-y-2 text-sm text-stone-600 lg:block">
                    <li>👉 Drag the card, use the buttons, or press ← and →.</li>
                    <li>✨ The yellow label says why a card is shown to you.</li>
                    <li>🧭 Now and then you get something new, so you do not only see more of the same.</li>
                </ul>
            </section>

            <section>
                <div id="swipe-deck" class="relative h-[29rem]" data-cards-url="{{ route('swipe.cards') }}" data-swipe-url="{{ route('swipe.store') }}" aria-live="polite">
                    <p class="pt-40 text-center text-stone-400">Loading cards…</p>
                </div>
                <div class="mt-4 flex items-center justify-center gap-6">
                    <button id="swipe-no" class="flex size-14 items-center justify-center rounded-full border-2 border-rose-400 bg-white text-2xl text-rose-600 shadow-sm hover:bg-rose-50" aria-label="Not for me">✕</button>
                    <button id="swipe-yes" class="flex size-14 items-center justify-center rounded-full border-2 border-teal-500 bg-white text-2xl text-teal-700 shadow-sm hover:bg-teal-50" aria-label="I like it">♥</button>
                </div>
            </section>

            <section class="lg:pt-10">
                <div class="card p-5">
                    <h2 class="panel-title">What we learned about your taste</h2>
                    <div id="taste" class="mt-3 flex flex-wrap gap-1.5 text-sm text-stone-500">Swipe a few cards…</div>
                    <a href="{{ route('discover') }}" class="mt-4 inline-block text-sm font-semibold text-teal-800 underline">See tours picked for you →</a>
                </div>
            </section>
        </div>
    @endif
</x-layout>
