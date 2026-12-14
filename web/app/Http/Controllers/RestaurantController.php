<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestaurantController extends Controller
{
    public function show(Request $request, int $id)
    {
        $restaurant = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.id', $id)
            ->where('restaurants.is_active', 1)
            ->select('restaurants.*', 'locations.city', 'locations.state')
            ->first();
        abort_if(! $restaurant, 404);

        // Opened from a recommendation card: remember that the user looked at it (their own row only).
        if (auth()->check() && $request->filled('rec')) {
            DB::table('recommendations')
                ->where('id', (int) $request->input('rec'))
                ->where('user_id', auth()->id())
                ->where('restaurant_id', $id)
                ->update(['is_viewed' => 1, 'updated_at' => now()]);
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

        return view('restaurants.show', compact('restaurant', 'menu', 'myRating', 'reviews', 'isFavourite'));
    }
}