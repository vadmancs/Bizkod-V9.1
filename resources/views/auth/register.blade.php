<x-layout title="Sign up">
<x-auth-split>
    <div class="card mx-auto w-full max-w-xl p-8">
        <h1 class="mb-4 text-2xl font-extrabold">Create your account</h1>
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <fieldset>
                <legend class="label">I am a…</legend>
                <div class="grid grid-cols-2 gap-2">
                    <label class="card flex cursor-pointer items-center gap-2 p-3 text-sm font-semibold has-checked:border-teal-600 has-checked:bg-teal-50">
                        <input class="check" type="radio" name="role" value="tourist" @checked(old('role', 'tourist') === 'tourist')> 🎒 Traveller
                    </label>
                    <label class="card flex cursor-pointer items-center gap-2 p-3 text-sm font-semibold has-checked:border-teal-600 has-checked:bg-teal-50">
                        <input class="check" type="radio" name="role" value="guide" @checked(old('role') === 'guide')> 🗺️ Local guide
                    </label>
                </div>
            </fieldset>
            <div>
                <label class="label" for="name">Name</label>
                <input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
            </div>
            <div>
                <label class="label" for="email">E-mail</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="new-password" minlength="10">
                <p class="mt-1 text-xs text-stone-500">At least 10 characters, with upper- and lower-case letters and a number.</p>
            </div>
            <div>
                <label class="label" for="password_confirmation">Repeat password</label>
                <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button class="btn btn-primary w-full">Sign up</button>
        </form>
        <p class="mt-4 text-sm text-stone-600">Already registered? <a class="font-semibold text-teal-800 underline" href="{{ route('login') }}">Log in</a></p>
    </div>
</x-auth-split>
</x-layout>
