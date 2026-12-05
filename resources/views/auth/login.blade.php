<x-layout title="Log in">
<x-auth-split>
    <div class="card mx-auto w-full max-w-xl p-8">
        <h1 class="mb-4 text-2xl font-extrabold">Welcome back</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="email">E-mail</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="flex items-center gap-2 text-sm"><input class="check" type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="btn btn-primary w-full">Log in</button>
        </form>
        <p class="mt-4 text-sm text-stone-600">New here? <a class="font-semibold text-teal-800 underline" href="{{ route('register') }}">Create an account</a></p>
    </div>

    @env('local')
        <div class="card mx-auto mt-4 w-full max-w-xl p-4 text-sm text-stone-600">
            <p class="font-semibold text-stone-800">Demo accounts (local only) · password: <code>password</code></p>
            <ul class="mt-1 list-inside list-disc">
                <li><code>tourist@example.com</code> – new tourist</li>
                <li><code>guide@example.com</code> – guide with requests waiting</li>
                <li><code>agency@example.com</code>, <code>admin@example.com</code></li>
            </ul>
        </div>
    @endenv
</x-auth-split>
</x-layout>
