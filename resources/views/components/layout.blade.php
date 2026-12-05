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
        $user?->loadMissing('verification');   // read once here; the menu and the reminders below use it

        // Main menu (also the phone tab bar, so at most five entries). The rest is in the account menu.
        $links = match (true) {
            $user === null => [['discover', 'Discover', 'compass']],
            $user->isTourist() => [['discover', 'Discover', 'compass'], ['swipe.index', 'Swipe', 'heart'], ['bookings.index', 'My trips', 'ticket'], ['chats.index', 'Chat', 'chat']],
            // A guide who has not booked the verification call yet only sees the verification steps.
            $user->isGuide() && ! $user->verification?->status->canPrepare() => [['guide.verification.show', 'Verification', 'badge'], ['messages', 'Notifications', 'mail']],
            $user->isGuide() => [['guide.calendar', 'Calendar', 'calendar'], ['guide.bookings.index', 'Bookings', 'inbox'], ['chats.index', 'Chat', 'chat'], ['guide.tours.index', 'My tours', 'map'], ['guide.payout.edit', 'Payout', 'wallet']],
            $user->isAdmin() => [['review.applications.index', 'Verification', 'badge'], ['admin.disputes.index', 'Disputes', 'scale'], ['discover', 'Discover', 'compass']],
            $user->isAgency() => [['agency.dashboard', 'Agency', 'building'], ['review.applications.index', 'Verification', 'badge'], ['discover', 'Discover', 'compass']],
            default => [['discover', 'Discover', 'compass'], ['swipe.index', 'Swipe', 'heart']],
        };
        // "Notifications" is the in-app copy of the e-mails and SMS we send.
        $more = match (true) {
            $user === null => [],
            $user->isGuide() && ! $user->verification?->status->canPrepare() => [['privacy.show', 'My data']],
            $user->isGuide() => [['messages', 'Notifications'], ['guide.reviews.index', 'My reviews'], ['guide.verification.show', 'My verification'], ['guide.profile.edit', 'My profile'], ['discover', 'Discover'], ['privacy.show', 'My data']],
            $user->isTourist() => [['messages', 'Notifications'], ['privacy.show', 'My data']],
            default => [['messages', 'Notifications'], ['swipe.index', 'Swipe'], ['privacy.show', 'My data']],
        };
        $isActive = fn (string $route) => request()->routeIs(preg_replace('/\.(index|show|edit)$/', '', $route).'*');
        $unread = $user ? $user->messages()->whereNull('read_at')->count() : 0;                       // notifications
        $unreadChat = $user && ($user->isTourist() || $user->isGuide()) ? app(\App\Services\Chat\ChatService::class)->unreadCount($user) : 0;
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

        <nav class="ml-10 hidden items-center gap-6 md:flex xl:gap-8" aria-label="Main">
            @foreach ($links as [$route, $label])
                <a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $isActive($route)]) @if($isActive($route)) aria-current="page" @endif>{{ $label }}@if ($route === 'chats.index' && $unreadChat > 0) <span class="nav-count">{{ $unreadChat }}</span>@elseif ($route === 'messages' && $unread > 0) <span class="nav-count">{{ $unread }}</span>@endif</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1">
            <a href="{{ route('discover') }}#q" class="icon-btn" aria-label="Search tours, guides and places">
                <x-icon name="search" />
            </a>
            <details class="profile-menu">
                <summary class="icon-btn relative" aria-label="{{ $user ? 'Account: '.$user->name.($unread ? ', '.$unread.' new notifications' : '') : 'Log in or sign up' }}">
                    <x-icon name="user" />
                    @if ($unread > 0) <span class="absolute top-1 right-1 size-2.5 rounded-full bg-sun" aria-hidden="true"></span> @endif
                </summary>
                <div class="profile-panel">
                    @auth
                        <p class="font-semibold">{{ $user->name }}</p>
                        <p class="mb-3 text-sm text-mist">{{ ucfirst($user->role->value) }}</p>
                        @foreach ($more as [$route, $label])
                            <a href="{{ route($route) }}" class="profile-link">{{ $label }}@if ($route === 'messages' && $unread > 0) <span class="nav-count">{{ $unread }}</span>@endif</a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="profile-link w-full text-left">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="profile-link">Log in</a>
                        <a href="{{ route('register') }}" class="profile-link">Sign up</a>
                        <a href="{{ route('register', ['as' => 'guide']) }}" class="profile-link">Become a guide</a>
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

        {{-- Reminders for guides: what still stands between them and bookings or money. --}}
        @if ($user?->isGuide() && $user->verification && ! request()->routeIs('guide.verification.*', 'guide.payout.*'))
            @php $vStatus = $user->verification->status; @endphp
            @if ($vStatus->canPrepare() && $vStatus !== \App\Enums\VerificationStatus::Verified)
                <a href="{{ route('guide.verification.show') }}" class="notice mb-4 block">
                    <span class="font-bold">Verification: {{ $vStatus->label() }}.</span> Your tours are hidden from travellers until you are verified. Open the verification page →</a>
            @elseif ($vStatus === \App\Enums\VerificationStatus::Verified && ! $user->canBePaid())
                <a href="{{ route('guide.payout.edit') }}" class="notice mb-4 block">
                    <span class="font-bold">Complete payout details to receive your earnings.</span> You can take bookings, but payouts are held until then →</a>
            @endif
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-line px-4 py-6 text-sm text-mist sm:px-6 lg:px-12">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <p>{{ config('app.name') }} · tours with licensed local guides, all over Serbia.</p>
            <nav class="flex flex-wrap gap-x-5 gap-y-1" aria-label="About">
                <a class="hover:text-paper" href="{{ route('terms') }}">Terms</a>
                <a class="hover:text-paper" href="{{ route('credits') }}">Photo credits</a>
                @guest <a class="hover:text-paper" href="{{ route('register', ['as' => 'guide']) }}">Become a guide</a> @endguest
            </nav>
        </div>
    </footer>

    {{-- Phone: app-style tab bar at the bottom --}}
    <nav class="tabbar md:hidden" aria-label="Main (mobile)">
        @foreach ($links as [$route, $label, $icon])
            <a href="{{ route($route) }}" @class(['tab', 'is-active' => $isActive($route)])>
                <x-icon :name="$icon" />{{ $label }}@if ($route === 'chats.index' && $unreadChat > 0) <span class="nav-count absolute top-1 right-[25%]">{{ $unreadChat }}</span>@endif
            </a>
        @endforeach
    </nav>
</body>
</html>
