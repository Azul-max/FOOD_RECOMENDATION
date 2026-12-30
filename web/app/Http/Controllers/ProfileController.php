<?php

namespace App\Http\Controllers;

use App\Services\AccountRemover;
use App\Services\EngineClient;
use App\Services\PreferenceReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show()
    {
        $userId = auth()->id();

        return view('profile.show', [
            'stats' => [
                'ratings' => DB::table('ratings')->where('user_id', $userId)->count(),
                'favourites' => DB::table('favourites')->where('user_id', $userId)->count(),
                'sessions' => DB::table('recommendations')->where('user_id', $userId)->distinct()->count('session_id'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash',
                Rule::unique('users', 'username')->ignore(auth()->id())],
        ]);

        // Only ever the logged-in user's own row
        DB::table('users')->where('id', auth()->id())->update([
            'name' => trim($data['name']),
            'nationality' => $data['nationality'] ?? null,
            'username' => $data['username'],
            'updated_at' => now(),
        ]);

        return redirect()->route('profile.show')->with('status', 'Your profile was updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password',
                Password::min(8)->letters()->numbers()],
        ]);

        // Saves the new password AND signs this account out everywhere else
        Auth::logoutOtherDevices($data['password']);
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('status', 'Your password was changed. Other devices were signed out.');
    }

    public function logoutOthers(Request $request): RedirectResponse
    {
        $request->validateWithBag('sessions', ['current_password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices($request->input('current_password'));

        return redirect()->route('profile.show')->with('status', 'Signed out of all your other devices.');
    }

    /** Permanent. Needs the password and the word DELETE. Administrators cannot delete themselves here. */
    public function destroy(Request $request, AccountRemover $remover, EngineClient $engine): RedirectResponse
    {
        $request->validateWithBag('delete', [
            'current_password' => ['required', 'current_password'],
            'confirm' => ['required', Rule::in(['DELETE'])],
        ], [
            'confirm.in' => 'Type the word DELETE in capital letters to confirm.',
        ]);

        if (auth()->user()->role === 'admin') {
            return back()->withErrors(['confirm' => 'Administrator accounts cannot be deleted here.'], 'delete');
        }

        $userId = auth()->id();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $remover->delete($userId);
        $engine->refresh();

        return redirect()->route('home')->with('status', 'Your account and all its data were deleted.');
    }

    /** A copy of everything the app holds about the user, as a JSON file. */
    public function export(): JsonResponse
    {
        $id = auth()->id();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => DB::table('users')->where('id', $id)
                ->first(['name', 'username', 'email', 'nationality', 'created_at', 'last_login']),
            'preferences' => PreferenceReader::forUser($id),
            'ratings' => DB::table('ratings')->join('restaurants', 'restaurants.id', '=', 'ratings.restaurant_id')
                ->where('ratings.user_id', $id)
                ->get(['restaurants.name as restaurant', 'ratings.rating_score', 'ratings.review_text', 'ratings.created_at']),
            'favourites' => DB::table('favourites')->join('restaurants', 'restaurants.id', '=', 'favourites.restaurant_id')
                ->where('favourites.user_id', $id)
                ->get(['restaurants.name as restaurant', 'favourites.created_at']),
            'recommendations_shown' => DB::table('recommendations')->join('restaurants', 'restaurants.id', '=', 'recommendations.restaurant_id')
                ->where('recommendations.user_id', $id)->orderBy('recommendations.id')
                ->get(['restaurants.name as restaurant', 'recommendations.rank_position', 'recommendations.reason', 'recommendations.created_at']),
            'feedback_given' => DB::table('recommendation_feedback')
                ->join('recommendations', 'recommendations.id', '=', 'recommendation_feedback.recommendation_id')
                ->join('restaurants', 'restaurants.id', '=', 'recommendations.restaurant_id')
                ->where('recommendation_feedback.user_id', $id)
                ->get(['restaurants.name as restaurant', 'recommendation_feedback.feedback_type', 'recommendation_feedback.created_at']),
            'recently_viewed' => DB::table('restaurant_views')->join('restaurants', 'restaurants.id', '=', 'restaurant_views.restaurant_id')
                ->where('restaurant_views.user_id', $id)->orderByDesc('restaurant_views.viewed_at')
                ->get(['restaurants.name as restaurant', 'restaurant_views.viewed_at']),
            'search_history' => DB::table('search_history')->where('user_id', $id)->orderByDesc('id')
                ->get(['query', 'filters', 'created_at']),
        ];

        return response()->json($data, 200, ['Content-Disposition' => 'attachment; filename="foodiefind-my-data.json"'],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
