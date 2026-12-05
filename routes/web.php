<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\Guide;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\SwipeController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

/*
| Login, logout and registration routes are registered by Laravel Fortify.
| Every POST/PUT/DELETE below is protected by CSRF tokens (web middleware).
*/

// ── Public: anyone can browse ───────────────────────────────────────────
Route::get('/', DiscoverController::class)->name('discover');
Route::get('/tours/{tour}', [TourController::class, 'show'])->name('tours.show');
Route::get('/guides/{guide}', [GuideController::class, 'show'])->name('guides.show');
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
});

// ── Guides ──────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:guide'])->prefix('guide')->name('guide.')->group(function () {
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

// ── Admins ──────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/disputes', [Admin\DisputeController::class, 'index'])->name('disputes.index');
    Route::get('/disputes/{dispute}', [Admin\DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/disputes/{dispute}/decide', [Admin\DisputeController::class, 'decide'])->name('disputes.decide');
});
