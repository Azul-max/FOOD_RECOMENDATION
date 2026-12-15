<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $real = fn () => DB::table('users')->where('is_simulated', 0);

        $stats = [
            'users_real'      => $real()->count(),
            'users_new_week'  => $real()->where('created_at', '>=', now()->subDays(7))->count(),
            'users_suspended' => $real()->where('is_active', 0)->count(),
            'users_simulated' => DB::table('users')->where('is_simulated', 1)->count(),

            'rest_active'     => DB::table('restaurants')->where('is_active', 1)->count(),
            'rest_inactive'   => DB::table('restaurants')->where('is_active', 0)->count(),
            'halal_certified' => DB::table('restaurants')->where('halal_status', 'halal_certified')->count(),
            'halal_not'       => DB::table('restaurants')->where('halal_status', 'not_halal')->count(),
            'halal_unknown'   => DB::table('restaurants')->where('halal_status', 'unknown')->count(),

            'ratings_real'    => DB::table('ratings')->join('users', 'users.id', '=', 'ratings.user_id')
                                    ->where('users.is_simulated', 0)->count(),
            'ratings_sim'     => DB::table('ratings')->join('users', 'users.id', '=', 'ratings.user_id')
                                    ->where('users.is_simulated', 1)->count(),

            'lists_seen'      => DB::table('recommendations')->distinct()->count('session_id'),
            'likes'           => DB::table('recommendation_feedback')->where('feedback_type', 'like')->count(),
            'dislikes'        => DB::table('recommendation_feedback')->where('feedback_type', 'dislike')->count(),
            'favourites'      => DB::table('favourites')->count(),
        ];

        $topRecommended = DB::table('recommendations')
            ->join('restaurants', 'restaurants.id', '=', 'recommendations.restaurant_id')
            ->select('restaurants.id', 'restaurants.name', DB::raw('COUNT(*) as total'))
            ->groupBy('restaurants.id', 'restaurants.name')
            ->orderByDesc('total')->limit(5)->get();

        $topFavourited = DB::table('favourites')
            ->join('restaurants', 'restaurants.id', '=', 'favourites.restaurant_id')
            ->select('restaurants.id', 'restaurants.name', DB::raw('COUNT(*) as total'))
            ->groupBy('restaurants.id', 'restaurants.name')
            ->orderByDesc('total')->limit(5)->get();

        $topRated = DB::table('restaurants')
            ->where('is_active', 1)->where('total_ratings', '>=', 3)
            ->orderByDesc('average_rating')->orderByDesc('total_ratings')
            ->limit(5)->get(['id', 'name', 'average_rating', 'total_ratings']);

        return view('admin.dashboard', compact('stats', 'topRecommended', 'topFavourited', 'topRated'));
    }
}