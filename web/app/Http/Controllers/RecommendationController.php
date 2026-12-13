<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use App\Services\PreferenceReader;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecommendationController extends Controller
{
    public function index(Request $request, EngineClient $engine)
    {
        $request->validate(['max_price' => ['nullable', 'numeric', 'min:1', 'max:1000']]);
        $maxPrice = $request->filled('max_price') ? (float) $request->input('max_price') : null;

        $userId = auth()->id();   // always the logged-in user, never a value from the browser
        $prefs  = PreferenceReader::forUser($userId);

        try {
            $response = $engine->recommend(
                $userId,
                Arr::only($prefs, ['cuisines', 'budget_max', 'preferred_state', 'requires_halal']),
                10,
                $maxPrice
            );
        } catch (\Throwable $e) {
            report($e);
            return view('recommendations.index', [
                'engineDown' => true, 'results' => [], 'note' => null,
                'prefs' => $prefs, 'maxPrice' => $maxPrice,
            ]);
        }

        // Save what we showed: this is the user's recommendation history.
        $sessionId = (string) Str::uuid();
        $results = [];
        DB::transaction(function () use ($response, $userId, $sessionId, &$results) {
            foreach ($response['results'] as $r) {
                $r['recommendation_id'] = DB::table('recommendations')->insertGetId([
                    'user_id'             => $userId,
                    'restaurant_id'       => $r['restaurant_id'],
                    'similarity_score'    => min(9.9999, max(0, round($r['score'], 4))),
                    'recommendation_type' => $r['recommendation_type'],
                    'session_id'          => $sessionId,
                    'rank_position'       => $r['rank'],
                    'reason'              => Str::limit($r['reason'], 250, ''),
                    'is_viewed'           => 0,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
                $results[] = $r;
            }
        });

        return view('recommendations.index', [
            'engineDown' => false,
            'results'    => $results,
            'note'       => $response['note'] ?? null,
            'prefs'      => $prefs,
            'maxPrice'   => $maxPrice,
        ]);
    }
}