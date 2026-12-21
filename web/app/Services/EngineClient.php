<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Talks to the Flask recommendation service. Only the server calls it, never the browser. */
class EngineClient
{
    private function http()
    {
        return Http::baseUrl(config('engine.url'))
            ->withHeaders(['X-API-Key' => config('engine.key')])
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('engine.timeout'));
    }

    /** Cuisines, states and price bands the engine knows. Cached for 5 minutes. */
    public function options(): array
    {
        return Cache::remember('engine.options', 300, function () {
            return $this->http()->get('/options')->throw()->json();
        });
    }

    /** Top-N restaurants for one user. Throws an exception if the service is down or refuses. */
    public function recommend(int $userId, array $prefs, int $n = 10, ?float $maxPrice = null): array
    {
        $payload = ['user_id' => $userId, 'prefs' => $prefs, 'n' => $n];
        if ($maxPrice !== null) {
            $payload['max_price'] = $maxPrice;
        }

        return $this->http()->post('/recommend', $payload)->throw()->json();
    }

    /** Recommendations from preferences alone (no account): used for guests and for "popular right now". */
    public function recommendForPrefs(array $prefs, int $n = 6): array
    {
        return $this->http()->post('/recommend', ['prefs' => $prefs, 'n' => $n])->throw()->json();
    }

    /** The restaurants most like the given one. Pass halal_level / vegetarian so the diet rules still apply. */
    public function similar(int $restaurantId, array $prefs = [], int $n = 4): array
    {
        $payload = ['restaurant_id' => $restaurantId, 'n' => $n];
        if ($prefs) {
            $payload['prefs'] = $prefs;
        }

        return $this->http()->post('/similar', $payload)->throw()->json();
    }

    /** Ask the engine to reload ratings and feedback now. Never fails the page if it is down. */
    public function refresh(): void
    {
        try {
            $this->http()->post('/refresh')->throw();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}