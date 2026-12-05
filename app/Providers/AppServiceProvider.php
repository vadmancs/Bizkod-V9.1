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
use Illuminate\Support\Facades\Route;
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

        // Debug pages show source code, queries and settings. Even when APP_DEBUG is left on,
        // only requests from this machine itself may see them – never somebody else in the network.
        if (config('app.debug') && ! $this->app->runningInConsole() && ! self::isThisMachine(request()->ip())) {
            config(['app.debug' => false]);
        }

        // Ids in addresses are whole numbers. MySQL would read "1abc" as 1, so "/tours/1abc" must not match at all.
        foreach (['tour', 'guide', 'place', 'booking', 'slot', 'conversation', 'dispute', 'verification', 'review', 'report', 'application', 'badge', 'agency', 'user', 'dayOff', 'day'] as $parameter) {
            Route::pattern($parameter, '[0-9]{1,18}');
        }

        // Rate limits, counted separately per purpose and per user (or IP for guests).
        $perUser = fn (string $name, int $perMinute) => RateLimiter::for(
            $name,
            fn (Request $request) => Limit::perMinute($perMinute)->by($name.':'.($request->user()?->id ?? $request->ip()))
        );
        $perUser('swipe', 120);      // swiping is fast by nature
        $perUser('bookings', 10);    // creating and paying bookings
        $perUser('codes', 10);       // check-out codes have 6 digits: guessing must be slow
        $perUser('sensitive', 6);    // data export, account deletion, reviews, reports, payout details
        $perUser('discover', 90);    // the search page is the heaviest one, and open to everybody
        $perUser('chat', 30);        // sending chat messages
        $perUser('verification', 12); // a guide's verification steps (resend link, SMS code, uploads, call)

        // One password rule for the whole app. In production it also rejects
        // passwords that appear in known data breaches.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->mixedCase()->numbers()->uncompromised()
            : Password::min(10)->mixedCase()->numbers());
    }

    /** Does the request come from the computer the app runs on? */
    public static function isThisMachine(?string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', '::1'], true);
    }
}
