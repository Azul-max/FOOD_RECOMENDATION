<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    public function store(Request $request, EngineClient $engine, int $id): RedirectResponse
    {
        $data = $request->validate([
            'rating_score' => ['required', 'integer', 'between:1,5'],
            'review_text'  => ['nullable', 'string', 'max:500'],
        ]);

        abort_if(! DB::table('restaurants')->where('id', $id)->where('is_active', 1)->exists(), 404);

        $userId = auth()->id();   // always the logged-in user

        DB::transaction(function () use ($data, $userId, $id) {
            $current = DB::table('ratings')->where('user_id', $userId)->where('restaurant_id', $id)->first();

            if ($current) {            // one rating per user per restaurant: update it
                DB::table('ratings')->where('id', $current->id)->update([
                    'rating_score' => $data['rating_score'],
                    'review_text'  => $data['review_text'] ?? null,
                    'updated_at'   => now(),
                ]);
            } else {
                DB::table('ratings')->insert([
                    'user_id'       => $userId,
                    'restaurant_id' => $id,
                    'rating_score'  => $data['rating_score'],
                    'review_text'   => $data['review_text'] ?? null,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }

            // Recalculate this restaurant's average and rating count
            DB::statement(
                'UPDATE restaurants r
                 LEFT JOIN (SELECT restaurant_id, AVG(rating_score) AS a, COUNT(*) AS n
                            FROM ratings WHERE restaurant_id = ? GROUP BY restaurant_id) x
                        ON x.restaurant_id = r.id
                 SET r.average_rating = COALESCE(ROUND(x.a, 2), 0), r.total_ratings = COALESCE(x.n, 0)
                 WHERE r.id = ?',
                [$id, $id]
            );
        });

        $engine->refresh();   // so the new rating affects the next recommendations straight away

        return redirect()->route('restaurants.show', $id)->with('status', 'Thanks! Your rating was saved.');
    }
}