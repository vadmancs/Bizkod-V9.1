@props(['title' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f766e">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 pb-20 font-sans text-stone-900 antialiased sm:pb-0">
    @php
        $user = auth()->user();
        $links = match (true) {
            $user === null => [['discover', 'Discover', '🧭']],
            $user->isTourist() => [['discover', 'Discover', '🧭'], ['swipe.index', 'Swipe', '💚'], ['bookings.index', 'My trips', '🎒'], ['privacy.show', 'My data', '🔒']],
            $user->isGuide() => [['guide.bookings.index', 'Bookings', '📬'], ['guide.tours.index', 'My tours', '🗺️'], ['discover', 'Discover', '🧭'], ['swipe.index', 'Swipe', '💚'], ['privacy.show', 'My data', '🔒']],
            $user->isAdmin() => [['admin.disputes.index', 'Disputes', '⚖️'], ['discover', 'Discover', '🧭'], ['swipe.index', 'Swipe', '💚'], ['privacy.show', 'My data', '🔒']],
            default => [['discover', 'Discover', '🧭'], ['swipe.index', 'Swipe', '💚'], ['privacy.show', 'My data', '🔒']],
        };
    @endphp

    <header class="sticky top-0 z-20 border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-10">
            <a href="{{ route('discover') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-teal-800">
                <span aria-hidden="true">📍</span>{{ config('app.name') }}
            </a>
            <nav class="ml-4 hidden items-center gap-1 sm:flex" aria-label="Main">
                @foreach ($links as [$route, $label])
                    <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs(Str::beforeLast($route, '.').'*')])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-2">
                @auth
                    <span class="hidden text-sm text-stone-500 md:inline">{{ $user->name }} · {{ ucfirst($user->role->value) }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Sign up</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- The page uses the whole width of the window. --}}
    <main class="px-4 py-6 sm:px-6 lg:px-10">
        @if (session('status'))
            <div class="mb-4 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>

    {{-- Phone: app-style tab bar at the bottom --}}
    <nav class="fixed inset-x-0 bottom-0 z-20 flex border-t border-stone-200 bg-white sm:hidden" aria-label="Main (mobile)">
        @foreach ($links as [$route, $label, $icon])
            <a href="{{ route($route) }}" @class(['flex flex-1 flex-col items-center gap-0.5 py-2 text-xs font-semibold', request()->routeIs(Str::beforeLast($route, '.').'*') ? 'text-teal-800' : 'text-stone-500'])>
                <span class="text-lg" aria-hidden="true">{{ $icon }}</span>{{ $label }}
            </a>
        @endforeach
    </nav>
</body>
</html>
