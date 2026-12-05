<x-layout title="Swipe">
    <div class="mx-auto max-w-sm">
        <h1 class="text-2xl font-extrabold tracking-tight">Would you enjoy this?</h1>
        <p class="text-sm text-stone-600">Swipe right if it sounds good, left if not. Every swipe improves your suggestions.</p>

        @if (! auth()->user()->personalization_consent)
            <div class="card mt-6 space-y-3 p-5">
                <p class="font-semibold">Swiping needs personalisation to be switched on.</p>
                <p class="text-sm text-stone-600">We would store your swipes to learn what you like. You can erase them at any time.</p>
                <form method="POST" action="{{ route('privacy.consent') }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="personalization_consent" value="1">
                    <button class="btn btn-primary">Switch on and start swiping</button>
                </form>
            </div>
        @else
            <div id="swipe-deck" class="relative mt-4 h-[29rem]" data-cards-url="{{ route('swipe.cards') }}" data-swipe-url="{{ route('swipe.store') }}" aria-live="polite">
                <p class="pt-40 text-center text-stone-400">Loading cards…</p>
            </div>

            <div class="mt-4 flex items-center justify-center gap-6">
                <button id="swipe-no" class="flex size-14 items-center justify-center rounded-full border-2 border-rose-400 bg-white text-2xl text-rose-600 shadow-sm hover:bg-rose-50" aria-label="Not for me">✕</button>
                <button id="swipe-yes" class="flex size-14 items-center justify-center rounded-full border-2 border-teal-500 bg-white text-2xl text-teal-700 shadow-sm hover:bg-teal-50" aria-label="I like it">♥</button>
            </div>
            <p class="mt-2 text-center text-xs text-stone-400">Tip: you can also use the ← and → keys.</p>

            <div class="card mt-6 p-4">
                <h2 class="text-sm font-bold text-stone-700">What we learned about your taste</h2>
                <div id="taste" class="mt-2 flex flex-wrap gap-1.5 text-sm text-stone-500">Swipe a few cards…</div>
                <a href="{{ route('discover') }}" class="mt-3 inline-block text-sm font-semibold text-teal-800 underline">See tours picked for you →</a>
            </div>
        @endif
    </div>
</x-layout>
