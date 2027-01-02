<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use App\Services\PreferenceReader;
use App\Services\RestaurantImageEnricher;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecommendationController extends Controller
{
    /** The page appears at once with skeleton cards; the list itself loads in the background (see fragment()). */
    public function index(Request $request, EngineClient $engine, RestaurantImageEnricher $imageEnricher)
    {
        $maxPrice = $this->maxPrice($request);
        $prefs = PreferenceReader::forUser(auth()->id());

        // ?plain=1 builds the list on the server (no JavaScript needed)
        $plain = $request->boolean('plain');
        $data = $plain ? $this->build($engine, $prefs, $maxPrice, $imageEnricher) : null;

        return view('recommendations.index', [
            'prefs' => $prefs,
            'maxPrice' => $maxPrice,
            'plain' => $plain,
            'data' => $data,
            'fragmentUrl' => route('fragments.recommendations', array_filter(['max_price' => $maxPrice])),
        ]);
    }

    /** The list of restaurant cards, as an HTML piece. */
    public function fragment(Request $request, EngineClient $engine, RestaurantImageEnricher $imageEnricher)
    {
        $maxPrice = $this->maxPrice($request);
        $prefs = PreferenceReader::forUser(auth()->id());

        return response()->view('fragments.recommendation-list',
            $this->build($engine, $prefs, $maxPrice, $imageEnricher) + ['prefs' => $prefs, 'maxPrice' => $maxPrice])
            ->header('Cache-Control', 'no-store');
    }

    /** A price limit typed into the URL is used only if it is a sensible number. */
    private function maxPrice(Request $request): ?float
    {
        $value = $request->query('max_price');

        return (is_numeric($value) && $value >= 1 && $value <= 1000) ? (float) $value : null;
    }

    private function build(EngineClient $engine, array $prefs, ?float $maxPrice, RestaurantImageEnricher $imageEnricher): array
    {
        $userId = auth()->id();   // always the logged-in user, never a value from the browser

        try {
            $response = $engine->recommend(
                $userId,
                Arr::only($prefs, ['cuisines', 'budget_max', 'preferred_state', 'requires_halal', 'halal_level', 'vegetarian', 'prefer_michelin']),
                10,
                $maxPrice
            );
        } catch (\Throwable $e) {
            report($e);

            return ['engineDown' => true, 'results' => [], 'note' => null];
        }

        $results = $this->saveHistory($userId, $response['results'] ?? []);

        return [
            'engineDown' => false,
            'results' => $imageEnricher->attach($results),
            'note' => $response['note'] ?? null,
        ];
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

        $newIds = array_map('intval', array_column($items, 'restaurant_id'));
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
                    'user_id' => $userId,
                    'restaurant_id' => $r['restaurant_id'],
                    'similarity_score' => min(9.9999, max(0, round($r['score'], 4))),
                    'recommendation_type' => $r['recommendation_type'],
                    'session_id' => $sessionId,
                    'rank_position' => $r['rank'],
                    'reason' => Str::limit($r['reason'], 250, ''),
                    'is_viewed' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $results[] = $r;
            }
        });

        return $results;
    }
}
