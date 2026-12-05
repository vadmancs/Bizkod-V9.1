<x-layout title="My data">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">My data &amp; privacy</h1>

    <div class="grid items-start gap-4 lg:grid-cols-2">
    <section class="card space-y-3 p-5">
        <h2 class="text-lg font-bold">Personal recommendations</h2>
        <p class="text-sm text-stone-600">
            When this is on, we store which tours and places you view, swipe and book ({{ $interactionCount }} actions so far)
            and use them only to sort suggestions for you. Switching it off erases that history.
        </p>
        <form method="POST" action="{{ route('privacy.consent') }}">
            @csrf @method('PUT')
            <input type="hidden" name="personalization_consent" value="{{ $user->personalization_consent ? 0 : 1 }}">
            <button @class(['btn', 'btn-primary' => ! $user->personalization_consent])>
                {{ $user->personalization_consent ? 'Switch off and erase my history' : 'Switch on' }}
            </button>
        </form>
    </section>

    @if ($user->personalization_consent)
        <section class="card space-y-3 p-5 lg:row-span-3">
            <h2 class="text-lg font-bold">What we think you like</h2>
            <p class="text-sm text-stone-600">This is the whole “algorithm”: a score per topic. Likes raise it, skips lower it, and old activity slowly fades.</p>
            @forelse ($taste as $row)
                <div class="flex items-center gap-3 text-sm">
                    <span class="w-36 shrink-0 font-semibold">{{ $row->tag->emoji }} {{ $row->tag->name }}</span>
                    <meter class="h-3 flex-1" min="0" max="{{ max(1, $taste->max('score')) }}" value="{{ max(0, $row->score) }}"></meter>
                    <span class="w-12 text-right tabular-nums text-stone-500">{{ number_format($row->score, 1) }}</span>
                </div>
            @empty
                <p class="text-sm text-stone-500">Nothing yet. <a class="font-semibold text-teal-800 underline" href="{{ route('swipe.index') }}">Swipe a few cards</a> or open some tours.</p>
            @endforelse
        </section>
    @endif

    <section class="card space-y-3 p-5">
        <h2 class="text-lg font-bold">Download my data</h2>
        <p class="text-sm text-stone-600">Everything we store about you, as a JSON file.</p>
        <a href="{{ route('privacy.export') }}" class="btn">Download</a>
    </section>

    <section class="card space-y-3 border-rose-200 p-5">
        <h2 class="text-lg font-bold text-rose-800">Delete my account</h2>
        <p class="text-sm text-stone-600">This permanently removes your account, bookings and history. It cannot be undone.</p>
        <form method="POST" action="{{ route('privacy.destroy') }}" class="flex flex-wrap items-end gap-3">
            @csrf @method('DELETE')
            <div>
                <label class="label" for="password">Confirm with your password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-danger">Delete account</button>
        </form>
    </section>
    </div>
</x-layout>
