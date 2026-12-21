<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use App\Services\PreferenceReader;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    private const ENGINE_KEYS = ['cuisines', 'budget_max', 'preferred_state', 'requires_halal',
                                 'halal_level', 'vegetarian', 'prefer_michelin'];

    public function index(EngineClient $engine)
    {
        $user  = auth()->user();
        $prefs = $user ? PreferenceReader::forUser($user->id) : null;
        $needsProfile = $prefs !== null && empty($prefs['cuisines']) && ! $prefs['preferred_state'];

        $topPicks = [];
        $popular = [];
        $engineDown = false;

        // The engine is optional here: if it is down the rest of the page still works.
        try {
            if ($user && ! $needsProfile) {
                $topPicks = $engine->recommend($user->id, Arr::only($prefs, self::ENGINE_KEYS), 6)['results'] ?? [];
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
                       'restaurants.halal_status', 'locations.city', 'locations.state'])
                ->map(fn ($r) => (array) $r);
        }

        $cuisineChips = DB::table('restaurants')->where('is_active', 1)
            ->select('cuisine_type', DB::raw('COUNT(*) as total'))
            ->groupBy('cuisine_type')->orderByDesc('total')->get()
            ->reject(fn ($c) => $c->cuisine_type === 'Other')->take(9)->values();

        return view('home', compact('topPicks', 'popular', 'recent', 'cuisineChips', 'engineDown', 'needsProfile'));
    }
}