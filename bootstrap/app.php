<?php

use App\Exceptions\BookingException;
use App\Http\Middleware\EnsureGuideStage;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustedHost;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(TrustedHost::class);   // before anything builds a link
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->alias(['role' => EnsureRole::class, 'guide.stage' => EnsureGuideStage::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A broken business rule ("sold out", "too late to reschedule"…) is not a crash:
        // send the person back to the form with the message.
        $exceptions->render(function (BookingException $e, Request $request) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        });
    })->create();
