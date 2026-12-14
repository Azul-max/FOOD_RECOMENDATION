<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class HistoryController extends Controller
{
    public function index()
    {
        $userId = auth()->id();

        // One "session" = one list of recommendations shown to the user
        $sessions = DB::table('recommendations')
            ->where('user_id', $userId)
            ->select('session_id', DB::raw('MIN(created_at) as shown_at'), DB::raw('COUNT(*) as items'))
            ->groupBy('session_id')
            ->orderByDesc('shown_at')
            ->paginate(10);

        $items = DB::table('recommendations')
            ->join('restaurants', 'restaurants.id', '=', 'recommendations.restaurant_id')
            ->leftJoin('recommendation_feedback', function ($join) use ($userId) {
                $join->on('recommendation_feedback.recommendation_id', '=', 'recommendations.id')
                     ->where('recommendation_feedback.user_id', '=', $userId);
            })
            ->where('recommendations.user_id', $userId)
            ->whereIn('recommendations.session_id', $sessions->pluck('session_id')->all())
            ->orderBy('recommendations.rank_position')
            ->get([
                'recommendations.session_id', 'recommendations.rank_position', 'recommendations.reason',
                'restaurants.id as restaurant_id', 'restaurants.name', 'restaurants.cuisine_type',
                'recommendation_feedback.feedback_type',
            ])
            ->groupBy('session_id');

        return view('history.index', compact('sessions', 'items'));
    }
}