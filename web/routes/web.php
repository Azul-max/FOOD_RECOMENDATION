<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RestaurantController as AdminRestaurantController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RestaurantComparisonController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\SearchController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureOnboarded;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/fragments/home', [HomeController::class, 'fragment'])->name('fragments.home');

// Anyone can search and look at a restaurant
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/compare', [RestaurantComparisonController::class, 'index'])->name('restaurants.compare');
Route::get('/restaurants/{id}', [RestaurantController::class, 'show'])->whereNumber('id')->name('restaurants.show');

// Only for visitors who are NOT logged in
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Logged in, but possibly not finished with the first-time questionnaire yet
Route::middleware(['auth', EnsureActive::class, AuthenticateSession::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->middleware('throttle:20,1')->name('onboarding.store');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');
});

// Logged in AND past the questionnaire (a suspended user is logged out on their next click)
Route::middleware(['auth', EnsureActive::class, AuthenticateSession::class, EnsureOnboarded::class])->group(function () {
    Route::get('/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::post('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations');
    Route::get('/fragments/recommendations', [RecommendationController::class, 'fragment'])->name('fragments.recommendations');
    Route::get('/history', [HistoryController::class, 'index'])->name('history');
    Route::post('/history/clear', [ActivityController::class, 'clearRecommendations'])->name('history.clear');
    Route::post('/recently-viewed/clear', [ActivityController::class, 'clearViewed'])->name('recently-viewed.clear');
    Route::post('/search-history/clear', [ActivityController::class, 'clearSearches'])->name('search-history.clear');

    Route::get('/favourites', [FavouriteController::class, 'index'])->name('favourites');
    Route::post('/restaurants/{id}/favourite', [FavouriteController::class, 'toggle'])
        ->whereNumber('id')->middleware('throttle:60,1')->name('favourite.toggle');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/export', [ProfileController::class, 'export'])->name('profile.export');
    Route::post('/profile/sessions/logout-others', [ProfileController::class, 'logoutOthers'])
        ->middleware('throttle:10,1')->name('profile.sessions.logout-others');
    Route::post('/profile/delete', [ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('profile.destroy');
    Route::post('/profile/password', [ProfileController::class, 'password'])
        ->middleware('throttle:10,1')->name('profile.password');

    Route::post('/restaurants/{id}/rating', [RatingController::class, 'store'])
        ->whereNumber('id')->middleware('throttle:30,1')->name('rating.store');
    Route::post('/recommendations/{recommendation}/feedback', [FeedbackController::class, 'store'])
        ->whereNumber('recommendation')->middleware('throttle:30,1')->name('feedback.store');
});

// Only for logged-in ADMINISTRATORS (anyone else gets a 403 page)
Route::middleware(['auth', EnsureActive::class, AuthenticateSession::class, EnsureAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/restaurants', [AdminRestaurantController::class, 'index'])->name('restaurants.index');
    Route::get('/restaurants/create', [AdminRestaurantController::class, 'create'])->name('restaurants.create');
    Route::post('/restaurants', [AdminRestaurantController::class, 'store'])->name('restaurants.store');
    Route::get('/restaurants/{id}/edit', [AdminRestaurantController::class, 'edit'])
        ->whereNumber('id')->name('restaurants.edit');
    Route::post('/restaurants/{id}', [AdminRestaurantController::class, 'update'])
        ->whereNumber('id')->name('restaurants.update');
    Route::post('/restaurants/{id}/toggle', [AdminRestaurantController::class, 'toggle'])
        ->whereNumber('id')->name('restaurants.toggle');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/{id}/toggle', [AdminUserController::class, 'toggle'])
        ->whereNumber('id')->name('users.toggle');
    Route::post('/users/{id}/unlock', [AdminUserController::class, 'unlock'])
        ->whereNumber('id')->name('users.unlock');
    Route::post('/users/{id}/delete', [AdminUserController::class, 'destroy'])
        ->whereNumber('id')->name('users.destroy');
});
