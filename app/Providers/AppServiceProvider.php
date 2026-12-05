<?php

namespace App\Providers;

use App\Models\PointOfInterest;
use App\Models\Tour;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SimulatedPaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Swap this one line to move from simulated payments to a real provider.
        $this->app->bind(PaymentGateway::class, SimulatedPaymentGateway::class);
    }

    public function boot(): void
    {
        // Store short names ("tour", "poi") instead of PHP class names in the database.
        Relation::enforceMorphMap([
            'tour' => Tour::class,
            'poi' => PointOfInterest::class,
            'user' => User::class,
        ]);

        // Fail loudly in development on N+1 queries and on silently ignored attributes.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Rate limits, counted separately per purpose and per user (or IP for guests).
        $perUser = fn (string $name, int $perMinute) => RateLimiter::for(
            $name,
            fn (Request $request) => Limit::perMinute($perMinute)->by($name.':'.($request->user()?->id ?? $request->ip()))
        );
        $perUser('swipe', 120);      // swiping is fast by nature
        $perUser('bookings', 10);    // creating and paying bookings
        $perUser('codes', 10);       // check-out codes have 6 digits: guessing must be slow
        $perUser('sensitive', 6);    // data export, account deletion, reviews, reports, payout details
        $perUser('chat', 30);        // sending chat messages
        $perUser('verification', 12); // a guide's verification steps (resend link, SMS code, uploads, call)

        // One password rule for the whole app. In production it also rejects
        // passwords that appear in known data breaches.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->mixedCase()->numbers()->uncompromised()
            : Password::min(10)->mixedCase()->numbers());
    }
}
