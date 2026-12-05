{{-- Error pages. They use no database and no login, so they also work when something is badly broken.
     The link uses APP_URL, not the address of the request: on the "unknown host" page that address is not ours. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-night p-6 font-sans text-paper antialiased">
    <main class="card w-full max-w-lg space-y-3 p-8 text-center">
        <p class="display text-7xl text-sun">@yield('code')</p>
        <h1 class="text-2xl font-extrabold tracking-tight">@yield('title')</h1>
        <p class="text-mist">@yield('message')</p>
        <p class="pt-2"><a class="btn btn-primary" href="{{ config('app.url') }}">Back to the start page</a></p>
    </main>
</body>
</html>
