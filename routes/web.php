<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Agency;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CreditsController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\Guide;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\Review;
use App\Http\Controllers\SwipeController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

/*
| Login, logout and registration routes are registered by Laravel Fortify.
| Every POST/PUT/DELETE below is protected by CSRF tokens (web middleware).
*/

// ── Public: anyone can browse ───────────────────────────────────────────
Route::get('/', DiscoverController::class)->name('discover')->middleware('throttle:discover');
Route::get('/tours/{tour}', [TourController::class, 'show'])->name('tours.show');
Route::get('/guides/{guide}', [GuideController::class, 'show'])->name('guides.show');
Route::get('/guides/{guide}/photo', [GuideController::class, 'photo'])->name('guides.photo');
Route::view('/terms', 'terms')->name('terms');
Route::get('/credits', CreditsController::class)->name('credits');
Route::get('/places/{place}', [PlaceController::class, 'show'])->name('places.show');

// ── Any signed-in user ──────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/home', HomeController::class)->name('home');

    // Shared by tourist and guide (the policy checks who may see which booking)
    Route::get('/bookings/{booking}/status', [BookingController::class, 'status'])->name('bookings.status');
    Route::post('/bookings/{booking}/demo-start', [BookingController::class, 'demoStart'])->name('bookings.demo-start');

    // Personal recommendations are for every account type: guides and agencies travel too.
    Route::get('/swipe', [SwipeController::class, 'index'])->name('swipe.index');
    Route::get('/swipe/cards', [SwipeController::class, 'cards'])->name('swipe.cards')->middleware('throttle:swipe');
    Route::post('/swipe', [SwipeController::class, 'store'])->name('swipe.store')->middleware('throttle:swipe');

    // Chat: private (tourist + guide) and one group chat per date of a group tour.
    Route::controller(ChatController::class)->name('chats.')->group(function () {
        Route::get('/chats', 'index')->name('index');
        Route::get('/chats/{conversation}', 'show')->name('show');
        Route::get('/chats/{conversation}/messages', 'poll')->name('poll');
        Route::post('/chats/{conversation}/messages', 'send')->name('send')->middleware('throttle:chat');
        Route::post('/bookings/{booking}/chat', 'forBooking')->name('booking');
        Route::post('/bookings/{booking}/group-chat', 'group')->name('group');
    });

    // In-app copy of every e-mail and SMS sent to this account.
    Route::get('/messages', MessageController::class)->name('messages');

    Route::get('/my-data', [PrivacyController::class, 'show'])->name('privacy.show');
    Route::put('/my-data/consent', [PrivacyController::class, 'consent'])->name('privacy.consent');
    Route::get('/my-data/export', [PrivacyController::class, 'export'])->name('privacy.export')->middleware('throttle:sensitive');
    Route::delete('/my-data', [PrivacyController::class, 'destroy'])->name('privacy.destroy')->middleware('throttle:sensitive');
});

// ── Tourists ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:tourist'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    // Booking: price summary → pay → booked
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/tours/{tour}/checkout', [BookingController::class, 'checkout'])->name('bookings.checkout');
    Route::post('/tours/{tour}/bookings', [BookingController::class, 'store'])->name('bookings.store')->middleware('throttle:bookings');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    // On the day of the tour, and the complaint window after it
    Route::prefix('/bookings/{booking}')->name('trip.')->controller(TripController::class)->group(function () {
        Route::post('/arrive', 'arrive')->name('arrive');
        Route::get('/scan', 'scan')->name('scan');
        Route::post('/cannot-find-guide', 'cantFindGuide')->name('cannot-find-guide');
        Route::post('/object', 'objectToNoShow')->name('object');
        Route::post('/problem', 'flagProblem')->name('problem');
        Route::delete('/problem', 'withdrawProblem')->name('problem.withdraw');
        Route::post('/check-out', 'checkOut')->name('check-out')->middleware('throttle:codes');
        Route::post('/confirm', 'confirmOk')->name('confirm');
        Route::post('/complaint', 'complain')->name('complaint');
        Route::post('/accept-offer', 'acceptOffer')->name('accept-offer');
    });

    // Ask a guide a question before booking.
    Route::post('/guides/{guide}/chat', [ChatController::class, 'start'])->name('chats.start')->middleware('throttle:sensitive');

    // After the tour: a verified review, or a report about the guide.
    Route::post('/bookings/{booking}/review', [FeedbackController::class, 'review'])->name('bookings.review')->middleware('throttle:sensitive');
    Route::post('/bookings/{booking}/report', [FeedbackController::class, 'report'])->name('bookings.report')->middleware('throttle:sensitive');
});

// ── Guides ──────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:guide'])->prefix('guide')->name('guide.')->group(function () {
    // Verification steps (docs/guide-onboarding-spec.md): always reachable for a guide.
    Route::controller(Guide\VerificationController::class)->prefix('/verification')->name('verification.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/email', 'resendEmail')->name('email.resend')->middleware('throttle:verification');
        Route::get('/email/{user}/{hash}', 'email')->name('email')->middleware('signed');
        Route::post('/phone', 'sendCode')->name('phone.send')->middleware('throttle:verification');
        Route::post('/phone/confirm', 'confirmPhone')->name('phone.confirm')->middleware('throttle:codes');
        Route::post('/documents', 'documents')->name('documents')->middleware('throttle:verification');
        Route::post('/call', 'call')->name('call')->middleware('throttle:verification');
    });

    // Everything else opens once the verification call is booked (tours stay hidden until "verified").
    Route::middleware('guide.stage')->group(function () {
        Route::get('/calendar', [Guide\CalendarController::class, 'index'])->name('calendar');
        Route::put('/calendar/hours', [Guide\CalendarController::class, 'hours'])->name('calendar.hours');
        Route::post('/calendar/days-off', [Guide\CalendarController::class, 'dayOff'])->name('calendar.days-off.store');
        Route::delete('/calendar/days-off/{dayOff}', [Guide\CalendarController::class, 'removeDayOff'])->name('calendar.days-off.destroy');

        Route::get('/calendar/print', [Guide\CalendarController::class, 'print'])->name('calendar.print');
        Route::get('/reviews', [Guide\ReviewController::class, 'index'])->name('reviews.index');
        Route::put('/reviews/{review}', [Guide\ReviewController::class, 'reply'])->name('reviews.reply')->middleware('throttle:sensitive');

        Route::get('/payout', [Guide\PayoutController::class, 'edit'])->name('payout.edit');
        Route::put('/payout', [Guide\PayoutController::class, 'update'])->name('payout.update')->middleware('throttle:sensitive');
        Route::post('/badges/{agency}', [Guide\ProfileController::class, 'applyForBadge'])->name('badges.apply')->middleware('throttle:sensitive');

        Route::get('/profile', [Guide\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Guide\ProfileController::class, 'update'])->name('profile.update');

        Route::resource('tours', Guide\TourController::class)->except(['show', 'destroy']);
        Route::post('/tours/{tour}/slots', [Guide\SlotController::class, 'store'])->name('slots.store');
        Route::delete('/tours/{tour}/slots/{slot}', [Guide\SlotController::class, 'destroy'])->name('slots.destroy')->scopeBindings();

        Route::prefix('/bookings')->name('bookings.')->controller(Guide\BookingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{booking}', 'show')->name('show');
            Route::get('/{booking}/code', 'code')->name('code');
            Route::get('/{booking}/qr.svg', 'qr')->name('qr');
            Route::post('/{booking}/arrive', 'arrive')->name('arrive');
            Route::post('/{booking}/start', 'start')->name('start');
            Route::post('/{booking}/end', 'end')->name('end');
            Route::post('/{booking}/cancel', 'cancel')->name('cancel');
            Route::post('/{booking}/offer', 'offer')->name('offer');
        });
    });
});

// ── Agencies ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:agency'])->prefix('agency')->name('agency.')->group(function () {
    Route::get('/', [Agency\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/applications/{application}', [Agency\DashboardController::class, 'decide'])->name('applications.decide');
    Route::delete('/badges/{badge}', [Agency\DashboardController::class, 'revoke'])->name('badges.revoke');
});

// ── Reviewers: admins (all cities) and agencies (their own city) ────────
Route::middleware(['auth', 'role:admin,agency'])->prefix('review')->name('review.')->group(function () {
    Route::controller(Review\ApplicationController::class)->prefix('/applications')->name('applications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{verification}', 'show')->name('show');
        Route::get('/{verification}/documents/{key}', 'document')->name('document')->middleware('signed');
        Route::put('/{verification}', 'save')->name('save');
        Route::post('/{verification}/approve', 'approve')->name('approve');
        Route::post('/{verification}/reject', 'reject')->name('reject');
        Route::post('/{verification}/ask', 'askForDocument')->name('ask');
        Route::post('/{verification}/ministry', 'ministry')->name('ministry');
        Route::post('/{verification}/suspend', 'suspend')->name('suspend');
        Route::post('/{verification}/reinstate', 'reinstate')->name('reinstate');
    });

    Route::get('/calls', [Review\CallController::class, 'index'])->name('calls.index');
    Route::put('/calls/hours', [Review\CallController::class, 'hours'])->name('calls.hours');
    Route::post('/calls/blocked', [Review\CallController::class, 'block'])->name('calls.block');
    Route::delete('/calls/blocked/{day}', [Review\CallController::class, 'unblock'])->name('calls.unblock');

    Route::get('/monitoring', [Review\MonitoringController::class, 'index'])->name('monitoring');
    Route::post('/reports/{report}/resolve', [Review\MonitoringController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('/audit', [Review\MonitoringController::class, 'audit'])->name('audit');
});

// ── Admins ──────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/disputes', [Admin\DisputeController::class, 'index'])->name('disputes.index');
    Route::get('/disputes/{dispute}', [Admin\DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/disputes/{dispute}/decide', [Admin\DisputeController::class, 'decide'])->name('disputes.decide');
});
