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
}