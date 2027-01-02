<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use App\Services\PreferenceReader;
use App\Services\RestaurantImageEnricher;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    private const ENGINE_KEYS = ['cuisines', 'budget_max', 'preferred_state', 'requires_halal',
        'halal_level', 'vegetarian', 'prefer_michelin'];

    /** The page itself appears at once. The engine-powered rows load in the background (see fragment()). */
    public function index(Request $request, EngineClient $engine, RestaurantImageEnricher $imageEnricher)
    {
        $user = auth()->user();
        $prefs = $user ? PreferenceReader::forUser($user->id) : null;
        $needsProfile = $this->needsProfile($prefs);

        // ?plain=1 builds everything on the server (no JavaScript needed)
        $plain = $request->boolean('plain');
        $recs = $plain ? $this->recs($engine, $prefs, $user?->id, $imageEnricher) : null;

        $recent = collect();
        if ($user) {
            $recent = DB::table('restaurant_views')
                ->join('restaurants', 'restaurants.id', '=', 'restaurant_views.restaurant_id')
                ->join('locations', 'locations.id', '=', 'restaurants.location_id')
                ->where('restaurant_views.user_id', $user->id)
                ->where('restaurants.is_active', 1)
                ->orderByDesc('restaurant_views.viewed_at')
                ->limit(8)
                ->get(['restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'restaurants.avg_price',
                    'restaurants.halal_status', 'restaurants.average_rating', 'restaurants.total_ratings',
                    'restaurants.image_url', 'restaurants.image_source', 'restaurants.image_creator',
                    'restaurants.image_license', 'restaurants.image_attribution', 'restaurants.image_source_url',
                    'restaurants.image_type',
                    'locations.city', 'locations.state'])
                ->map(fn ($r) => (array) $r);
        }

        $cuisineChips = DB::table('restaurants')->where('is_active', 1)
            ->select('cuisine_type', DB::raw('COUNT(*) as total'))
            ->groupBy('cuisine_type')->orderByDesc('total')->get()
            ->reject(fn ($c) => $c->cuisine_type === 'Other')->take(9)->values();

        return view('home', compact('recent', 'cuisineChips', 'needsProfile', 'plain', 'recs'));
    }

    /** "Top picks" and "Popular right now", as an HTML piece the page loads in the background. */
    public function fragment(EngineClient $engine, RestaurantImageEnricher $imageEnricher)
    {
        $user = auth()->user();
        $prefs = $user ? PreferenceReader::forUser($user->id) : null;

        return response()->view('fragments.home-recs', $this->recs($engine, $prefs, $user?->id, $imageEnricher))
            ->header('Cache-Control', 'no-store');
    }

    private function needsProfile(?array $prefs): bool
    {
        return $prefs !== null && empty($prefs['cuisines']) && ! $prefs['preferred_state'];
    }

    /** The engine is optional here: if it is down the rest of the page still works. */
    private function recs(EngineClient $engine, ?array $prefs, ?int $userId, RestaurantImageEnricher $imageEnricher): array
    {
        $topPicks = [];
        $popular = [];
        $engineDown = false;

        try {
            if ($userId !== null && ! $this->needsProfile($prefs)) {
                $topPicks = $engine->recommend($userId, Arr::only($prefs, self::ENGINE_KEYS), 6)['results'] ?? [];
            }

            // "Popular right now": no cuisine or place, so the engine ranks by rating. Diet and budget still apply.
            $generic = ['cuisines' => [], 'preferred_state' => null, 'budget_max' => $prefs['budget_max'] ?? 50.0];
            if ($prefs) {
                $generic += Arr::only($prefs, ['halal_level', 'vegetarian', 'requires_halal']);
            }
            $already = array_column($topPicks, 'restaurant_id');
            $popular = collect($engine->recommendForPrefs($generic, 12)['results'] ?? [])
                ->reject(fn ($r) => in_array($r['restaurant_id'], $already, true))
                ->take(6)->values()->all();
        } catch (\Throwable $e) {
            report($e);
            $engineDown = true;
        }

        $restaurantIds = array_unique(array_merge(
            array_column($topPicks, 'restaurant_id'),
            array_column($popular, 'restaurant_id')
        ));
        $ratings = DB::table('restaurants')->whereIn('id', $restaurantIds)
            ->get(['id', 'average_rating', 'total_ratings'])->keyBy('id');
        $topPicks = $imageEnricher->attach($this->withRatings($topPicks, $ratings));
        $popular = $imageEnricher->attach($this->withRatings($popular, $ratings));

        return compact('topPicks', 'popular', 'engineDown');
    }

    private function withRatings(array $restaurants, Collection $ratings): array
    {
        return array_map(function (array $restaurant) use ($ratings): array {
            $rating = $ratings->get($restaurant['restaurant_id']);
            $restaurant['average_rating'] = $rating?->average_rating;
            $restaurant['total_ratings'] = $rating?->total_ratings ?? 0;

            return $restaurant;
        }, $restaurants);
    }
}
