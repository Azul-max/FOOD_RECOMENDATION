<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Permanently removes a user and everything that belongs to them. */
class AccountRemover
{
    public function delete(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            // Children first, so this works whether or not the database cascades deletes
            foreach (['recommendation_feedback', 'recommendations', 'ratings', 'favourites',
                'restaurant_views', 'search_history', 'user_preferences'] as $table) {
                DB::table($table)->where('user_id', $userId)->delete();
            }
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }
            DB::table('users')->where('id', $userId)->delete();

            // Their ratings are gone, so recalculate every restaurant's average
            DB::statement(
                'UPDATE restaurants r
                 LEFT JOIN (SELECT restaurant_id, AVG(rating_score) AS a, COUNT(*) AS n
                            FROM ratings GROUP BY restaurant_id) x ON x.restaurant_id = r.id
                 SET r.average_rating = COALESCE(ROUND(x.a, 2), 0), r.total_ratings = COALESCE(x.n, 0)'
            );
        });
    }
}
