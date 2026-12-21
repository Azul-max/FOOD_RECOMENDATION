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
                Arr::only($prefs, ['cuisines', 'budget_max', 'preferred_state', 'requires_halal', 'halal_level', 'vegetarian', 'prefer_michelin']),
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

        $results = $this->saveHistory($userId, $response['results'] ?? []);

        return view('recommendations.index', [
            'engineDown' => false,
            'results'    => $results,
            'note'       => $response['note'] ?? null,
            'prefs'      => $prefs,
            'maxPrice'   => $maxPrice,
        ]);
    }

    /**
     * Save what we showed (the recommendation history). If the list is exactly the same as the
     * user's previous one (for example they just reloaded the page), reuse it instead of saving
     * ten more rows, so history stays readable and feedback stays attached to the same rows.
     */
    private function saveHistory(int $userId, array $items): array
    {
        if (count($items) === 0) {
            return [];
        }

        $lastSession = DB::table('recommendations')->where('user_id', $userId)->orderByDesc('id')->value('session_id');
        $last = $lastSession
            ? DB::table('recommendations')->where('user_id', $userId)->where('session_id', $lastSession)
                ->orderBy('rank_position')->get(['id', 'restaurant_id'])
            : collect();

        $newIds  = array_map('intval', array_column($items, 'restaurant_id'));
        $lastIds = $last->pluck('restaurant_id')->map(fn ($v) => (int) $v)->all();

        $results = [];
        if ($newIds === $lastIds) {
            foreach ($items as $i => $r) {
                $r['recommendation_id'] = $last[$i]->id;
                $results[] = $r;
            }
            return $results;
        }

        $sessionId = (string) Str::uuid();
        DB::transaction(function () use ($items, $userId, $sessionId, &$results) {
            foreach ($items as $r) {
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

        return $results;
    }
}