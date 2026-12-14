<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');

// Anyone can search and look at a restaurant
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/restaurants/{id}', [RestaurantController::class, 'show'])->whereNumber('id')->name('restaurants.show');

// Only for visitors who are NOT logged in
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Only for logged-in users
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::post('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations');
    Route::get('/history', [HistoryController::class, 'index'])->name('history');

    Route::get('/favourites', [FavouriteController::class, 'index'])->name('favourites');
    Route::post('/restaurants/{id}/favourite', [FavouriteController::class, 'toggle'])
        ->whereNumber('id')->middleware('throttle:60,1')->name('favourite.toggle');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'password'])
        ->middleware('throttle:10,1')->name('profile.password');

    Route::post('/restaurants/{id}/rating', [RatingController::class, 'store'])
        ->whereNumber('id')->middleware('throttle:30,1')->name('rating.store');
    Route::post('/recommendations/{recommendation}/feedback', [FeedbackController::class, 'store'])
        ->whereNumber('recommendation')->middleware('throttle:30,1')->name('feedback.store');
});