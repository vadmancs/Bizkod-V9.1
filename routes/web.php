<?php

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

    Route::get('/my-data', [PrivacyController::class, 'show'])->name('privacy.show');
    Route::put('/my-data/consent', [PrivacyController::class, 'consent'])->name('privacy.consent');
    Route::get('/my-data/export', [PrivacyController::class, 'export'])->name('privacy.export')->middleware('throttle:sensitive');
    Route::delete('/my-data', [PrivacyController::class, 'destroy'])->name('privacy.destroy')->middleware('throttle:sensitive');
});

// ── Tourists ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:tourist'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::get('/swipe', [SwipeController::class, 'index'])->name('swipe.index');
    Route::get('/swipe/cards', [SwipeController::class, 'cards'])->name('swipe.cards')->middleware('throttle:swipe');
    Route::post('/swipe', [SwipeController::class, 'store'])->name('swipe.store')->middleware('throttle:swipe');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/tours/{tour}/bookings', [BookingController::class, 'store'])->name('bookings.store')->middleware('throttle:bookings');
    Route::post('/bookings/{booking}/pay', [BookingController::class, 'pay'])->name('bookings.pay')->middleware('throttle:bookings');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
});

// ── Guides ──────────────────────────────────────────────────────────────
Route::middleware(['auth', 'role:guide'])->prefix('guide')->name('guide.')->group(function () {
    Route::get('/profile', [Guide\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Guide\ProfileController::class, 'update'])->name('profile.update');

    Route::resource('tours', Guide\TourController::class)->except(['show', 'destroy']);
    Route::post('/tours/{tour}/slots', [Guide\SlotController::class, 'store'])->name('slots.store');
    Route::delete('/tours/{tour}/slots/{slot}', [Guide\SlotController::class, 'destroy'])->name('slots.destroy')->scopeBindings();

    Route::get('/bookings', [Guide\BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{booking}/accept', [Guide\BookingController::class, 'accept'])->name('bookings.accept');
    Route::post('/bookings/{booking}/decline', [Guide\BookingController::class, 'decline'])->name('bookings.decline');
    Route::post('/bookings/{booking}/complete', [Guide\BookingController::class, 'complete'])->name('bookings.complete');
});
