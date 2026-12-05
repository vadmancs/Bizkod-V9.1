@props(['title' => null, 'hero' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0c1a22">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-night pb-20 font-sans text-paper antialiased md:pb-0">
    @php
        $user = auth()->user();
        $links = match (true) {
            $user === null => [['discover', 'Discover', 'compass']],
            $user->isTourist() => [['discover', 'Discover', 'compass'], ['swipe.index', 'Swipe', 'heart'], ['bookings.index', 'My trips', 'ticket'], ['privacy.show', 'My data', 'shield']],
            $user->isGuide() => [['guide.bookings.index', 'Bookings', 'inbox'], ['guide.tours.index', 'My tours', 'map'], ['discover', 'Discover', 'compass'], ['privacy.show', 'My data', 'shield']],
            $user->isAdmin() => [['admin.disputes.index', 'Disputes', 'scale'], ['discover', 'Discover', 'compass'], ['privacy.show', 'My data', 'shield']],
            default => [['discover', 'Discover', 'compass'], ['privacy.show', 'My data', 'shield']],
        };
        $isActive = fn (string $route) => request()->routeIs(Str::beforeLast($route, '.').'*');
    @endphp

    {{-- Over the hero photo the bar is transparent; on other pages it sits on a dark strip. --}}
    <header @class(['topbar', 'topbar-overlay' => $hero, 'topbar-solid' => ! $hero])>
        <a href="{{ route('discover') }}" class="logo" aria-label="{{ config('app.name') }} home">
            <svg class="size-7" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M16 29s-9-8.2-9-15a9 9 0 0 1 18 0c0 6.8-9 15-9 15z"/>
                <circle cx="16" cy="14" r="3.2"/>
            </svg>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="ml-10 hidden items-center gap-8 md:flex" aria-label="Main">
            @foreach ($links as [$route, $label])
                <a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $isActive($route)]) @if($isActive($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1">
            <a href="{{ route('discover') }}#q" class="icon-btn" aria-label="Search tours, guides and places">
                <x-icon name="search" />
            </a>
            <details class="profile-menu">
                <summary class="icon-btn" aria-label="{{ $user ? 'Account: '.$user->name : 'Log in or sign up' }}">
                    <x-icon name="user" />
                </summary>
                <div class="profile-panel">
                    @auth
                        <p class="font-semibold">{{ $user->name }}</p>
                        <p class="mb-3 text-sm text-mist">{{ ucfirst($user->role->value) }}</p>
                        <a href="{{ route('privacy.show') }}" class="profile-link">My data</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="profile-link w-full text-left">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="profile-link">Log in</a>
                        <a href="{{ route('register') }}" class="profile-link">Sign up</a>
                    @endauth
                </div>
            </details>
        </div>
    </header>

    {{ $hero }}

    {{-- The page uses the whole width of the window. --}}
    <main @class(['px-4 sm:px-6 lg:px-12', 'py-8' => ! $hero, 'pt-4 pb-10' => $hero]) @if($hero) id="explore" @endif>
        @if (session('status'))
            <div class="mb-4 rounded-xl border border-sun/40 bg-sun/10 px-4 py-3 text-sm font-medium text-sun" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-200" role="alert">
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
    <nav class="tabbar md:hidden" aria-label="Main (mobile)">
        @foreach ($links as [$route, $label, $icon])
            <a href="{{ route($route) }}" @class(['tab', 'is-active' => $isActive($route)])>
                <x-icon :name="$icon" />{{ $label }}
            </a>
        @endforeach
    </nav>
</body>
</html>
