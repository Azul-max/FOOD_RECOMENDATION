<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class FavouriteController extends Controller
{
    public function index()
    {
        $favourites = DB::table('favourites')
            ->join('restaurants', 'restaurants.id', '=', 'favourites.restaurant_id')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('favourites.user_id', auth()->id())
            ->where('restaurants.is_active', 1)
            ->orderByDesc('favourites.created_at')
            ->get([
                'restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'restaurants.price_range',
                'restaurants.avg_price', 'restaurants.halal_status', 'restaurants.average_rating',
                'restaurants.total_ratings', 'locations.city', 'locations.state',
                'favourites.created_at as saved_at',
            ]);

        return view('favourites.index', compact('favourites'));
    }

    /** Save the restaurant if it is not saved yet, remove it if it is. */
    public function toggle(int $id, EngineClient $engine): RedirectResponse
    {
        abort_if(! DB::table('restaurants')->where('id', $id)->where('is_active', 1)->exists(), 404);

        $userId = auth()->id();
        $removed = DB::table('favourites')->where('user_id', $userId)->where('restaurant_id', $id)->delete();

        if (! $removed) {
            DB::table('favourites')->insertOrIgnore([   // the unique key stops duplicates
                'user_id' => $userId,
                'restaurant_id' => $id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $engine->refresh();

        return back()->with('status', $removed ? 'Removed from your favourites.' : 'Saved to your favourites.');
    }
}
