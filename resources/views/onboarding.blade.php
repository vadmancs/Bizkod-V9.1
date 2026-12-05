<x-layout title="Welcome">
    <div class="card p-6">
        <h1 class="text-2xl font-extrabold">Hi {{ $user->name }} 👋 What do you enjoy?</h1>
        <p class="mt-1 text-stone-600">Pick a few interests so the first suggestions already fit you. You can skip this.</p>

        <form method="POST" action="{{ route('onboarding.store') }}" class="mt-6 space-y-6">
            @csrf
            <div class="flex flex-wrap gap-2">
                @foreach ($tags as $tag)
                    <label class="cursor-pointer rounded-full border border-stone-300 bg-white px-3 py-1.5 text-sm font-semibold has-checked:border-teal-700 has-checked:bg-teal-700 has-checked:text-white">
                        <input class="sr-only" type="checkbox" name="interests[]" value="{{ $tag->id }}"> {{ $tag->emoji }} {{ $tag->name }}
                    </label>
                @endforeach
            </div>

            <label class="flex items-start gap-3 rounded-xl bg-stone-100 p-4 text-sm">
                <input type="hidden" name="personalization_consent" value="0">
                <input class="check mt-0.5" type="checkbox" name="personalization_consent" value="1">
                <span>
                    <span class="font-semibold">Personalise my recommendations.</span>
                    We will remember your interests, swipes, viewed tours and bookings to suggest better tours.
                    This is optional – you can switch it off and erase the history at any time under “My data”.
                </span>
            </label>

            <button class="btn btn-primary">Continue</button>
        </form>
    </div>
</x-layout>
