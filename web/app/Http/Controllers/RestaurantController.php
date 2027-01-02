<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use App\Services\PreferenceReader;
use App\Services\RestaurantImageEnricher;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RestaurantController extends Controller
{
    public function show(Request $request, EngineClient $engine, RestaurantImageEnricher $imageEnricher, int $id)
    {
        $restaurant = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.id', $id)
            ->where('restaurants.is_active', 1)
            ->select('restaurants.*', 'locations.city', 'locations.state')
            ->first();
        abort_if(! $restaurant, 404);

        if (auth()->check()) {
            // Opened from a recommendation card: remember that the user looked at it (their own row only).
            if ($request->filled('rec')) {
                DB::table('recommendations')
                    ->where('id', (int) $request->input('rec'))
                    ->where('user_id', auth()->id())
                    ->where('restaurant_id', $id)
                    ->update(['is_viewed' => 1, 'updated_at' => now()]);
            }
            $this->rememberView(auth()->id(), $id);
        }

        $menu = DB::table('menu_items')->where('restaurant_id', $id)->orderBy('id')->limit(8)->get();

        $myRating = auth()->check()
            ? DB::table('ratings')->where('user_id', auth()->id())->where('restaurant_id', $id)->first()
            : null;

        $reviews = DB::table('ratings')
            ->join('users', 'users.id', '=', 'ratings.user_id')
            ->where('ratings.restaurant_id', $id)
            ->whereNotNull('ratings.review_text')
            ->where('ratings.review_text', '<>', '')
            ->orderByDesc('ratings.updated_at')
            ->limit(5)
            ->get(['users.username', 'ratings.rating_score', 'ratings.review_text', 'ratings.updated_at']);

        $isFavourite = auth()->check()
            && DB::table('favourites')->where('user_id', auth()->id())->where('restaurant_id', $id)->exists();

        $similar = $imageEnricher->attach($this->similar($engine, $id));

        return view('restaurants.show', compact('restaurant', 'menu', 'myRating', 'reviews', 'isFavourite', 'similar'));
    }

    /** "More like this". The visitor's halal and vegetarian settings still apply. An engine outage just hides it. */
    private function similar(EngineClient $engine, int $id): array
    {
        $prefs = auth()->check()
            ? Arr::only(PreferenceReader::forUser(auth()->id()), ['halal_level', 'vegetarian'])
            : [];

        try {
            return $engine->similar($id, $prefs, 4)['results'] ?? [];
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    /** Remember the visit for "recently viewed", and keep only the 20 most recent. */
    private function rememberView(int $userId, int $restaurantId): void
    {
        DB::table('restaurant_views')->upsert(
            [['user_id' => $userId, 'restaurant_id' => $restaurantId, 'viewed_at' => now()]],
            ['user_id', 'restaurant_id'],
            ['viewed_at']
        );

        $keep = DB::table('restaurant_views')->where('user_id', $userId)
            ->orderByDesc('viewed_at')->orderByDesc('id')->limit(20)->pluck('id');
        DB::table('restaurant_views')->where('user_id', $userId)->whereNotIn('id', $keep)->delete();
    }
}
