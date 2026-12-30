<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** Lets people clear the things the app remembers about their activity. */
class ActivityController extends Controller
{
    public function clearViewed(): RedirectResponse
    {
        DB::table('restaurant_views')->where('user_id', auth()->id())->delete();

        return back()->with('status', 'Your recently viewed list was cleared.');
    }

    public function clearSearches(): RedirectResponse
    {
        DB::table('search_history')->where('user_id', auth()->id())->delete();

        return back()->with('status', 'Your search history was cleared.');
    }

    /** Also forgets the Helpful / Not for me votes, because they hang off the recommendations. */
    public function clearRecommendations(): RedirectResponse
    {
        DB::transaction(function () {
            DB::table('recommendation_feedback')->where('user_id', auth()->id())->delete();
            DB::table('recommendations')->where('user_id', auth()->id())->delete();
        });

        return back()->with('status', 'Your recommendation history was cleared.');
    }
}
