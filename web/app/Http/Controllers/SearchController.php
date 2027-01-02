<?php

namespace App\Http\Controllers;

use App\Services\PreferenceReader;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SearchController extends Controller
{
    public const SORTS = [
        'relevance' => 'Best match',
        'rating' => 'Highest rated',
        'price_low' => 'Price: low to high',
        'price_high' => 'Price: high to low',
        'name' => 'Name A to Z',
    ];

    public const HALAL = ['muslim_friendly' => 'Muslim-friendly', 'certified' => 'Halal-certified only'];

    public const PRICES = ['budget' => 'Budget', 'moderate' => 'Moderate', 'expensive' => 'Expensive'];

    public function index(Request $request)
    {
        // Values we allow in the filters, read from the data itself
        $cuisines = DB::table('restaurants')->where('is_active', 1)->distinct()
            ->orderBy('cuisine_type')->pluck('cuisine_type')->all();
        $states = DB::table('locations')
            ->join('restaurants', 'restaurants.location_id', '=', 'locations.id')
            ->where('restaurants.is_active', 1)->distinct()
            ->orderBy('locations.state')->pluck('locations.state')->all();

        // A search page should not throw errors at visitors: bad filter values are simply ignored.
        $validator = Validator::make($request->all(), [
            'q' => ['nullable', 'string', 'max:100'],
            'cuisine' => ['nullable', 'array'],
            'cuisine.*' => ['string', Rule::in($cuisines)],
            'state' => ['nullable', 'string', Rule::in($states)],
            'price' => ['nullable', 'array'],
            'price.*' => ['string', Rule::in(array_keys(self::PRICES))],
            'max_price' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
            'halal' => ['nullable', Rule::in(['muslim_friendly', 'certified', '1'])],
            'vegetarian' => ['nullable', 'boolean'],
            'michelin' => ['nullable', 'boolean'],
            'open24' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'restaurants' => ['nullable', 'array', 'max:3'],
            'restaurants.*' => [
                'integer',
                'distinct',
                Rule::exists('restaurants', 'id')->where(fn (Builder $query): Builder => $query->where('is_active', 1)),
            ],
        ]);
        $data = $validator->valid();
        $problems = $validator->errors();
        $ignoredSomething = $validator->fails();

        $term = trim((string) ($data['q'] ?? ''));
        $escaped = addcslashes($term, '%_\\');       // so a typed % or _ is not treated as a wildcard
        $halal = $data['halal'] ?? null;
        if ($halal === '1') {                        // older links used halal=1 for certified
            $halal = 'certified';
        }
        $flag = fn (string $key) => ! $problems->has($key) && $request->boolean($key);
        $vegetarian = $flag('vegetarian');
        $michelin = $flag('michelin');
        $open24 = $flag('open24');
        $sort = $data['sort'] ?? 'relevance';

        // The valid filters as URL parameters (used for the "remove" chips and for search history)
        $params = array_filter([
            'q' => $term !== '' ? $term : null,
            'cuisine' => $data['cuisine'] ?? null,
            'state' => $data['state'] ?? null,
            'price' => $data['price'] ?? null,
            'max_price' => $data['max_price'] ?? null,
            'min_rating' => $data['min_rating'] ?? null,
            'halal' => $halal,
            'vegetarian' => $vegetarian ? '1' : null,
            'michelin' => $michelin ? '1' : null,
            'open24' => $open24 ? '1' : null,
            'sort' => $sort !== 'relevance' ? $sort : null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);

        $searchFilters = Arr::except($params, ['q']);
        $meaningfulFilters = Arr::except($searchFilters, ['sort']);

        $query = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.is_active', 1)
            ->select(
                'restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'restaurants.price_range',
                'restaurants.avg_price', 'restaurants.halal_status', 'restaurants.average_rating',
                'restaurants.total_ratings', 'restaurants.michelin', 'locations.city', 'locations.state', 'restaurants.image_url', 'restaurants.image_source', 'restaurants.image_creator',
                'restaurants.image_license', 'restaurants.image_attribution', 'restaurants.image_source_url',
                'restaurants.image_type'
            );

        if ($term !== '') {
            $query->where(function ($w) use ($escaped) {
                $w->where('restaurants.name', 'like', '%'.$escaped.'%')
                    ->orWhere('locations.city', 'like', '%'.$escaped.'%');
            });
        }
        if (! empty($data['cuisine'])) {
            $query->whereIn('restaurants.cuisine_type', $data['cuisine']);
        }
        if (! empty($data['state'])) {
            $query->where('locations.state', $data['state']);
        }
        if (! empty($data['price'])) {
            $query->whereIn('restaurants.price_range', $data['price']);
        }
        if (! empty($data['max_price'])) {
            $query->where('restaurants.avg_price', '<=', $data['max_price']);
        }
        if (! empty($data['min_rating'])) {
            $query->where('restaurants.total_ratings', '>=', 1)
                ->where('restaurants.average_rating', '>=', $data['min_rating']);
        }
        // The same rule the recommendation engine uses, so Explore and For You never disagree
        if ($halal === 'certified') {
            $query->where('restaurants.halal_status', 'halal_certified');
        } elseif ($halal === 'muslim_friendly') {
            $query->where(function ($w) {
                $w->where('restaurants.halal_status', 'halal_certified')->orWhere(function ($x) {
                    $x->whereIn('restaurants.saji_halal_label', ['halal', 'pengusaha-muslim'])
                        ->where('restaurants.halal_status', '!=', 'not_halal');
                });
            });
        }
        if ($vegetarian) {
            $query->where('restaurants.saji_halal_label', 'vegetarian');
        }
        if ($michelin) {
            $query->whereNotNull('restaurants.michelin');
        }
        if ($open24) {
            $query->where('restaurants.is_24h', 1);
        }

        switch ($sort) {
            case 'price_low':
                $query->orderBy('restaurants.avg_price');
                break;
            case 'price_high':
                $query->orderByDesc('restaurants.avg_price');
                break;
            case 'name':
                $query->orderBy('restaurants.name');
                break;
            case 'rating':
                $query->orderByDesc('restaurants.average_rating')->orderByDesc('restaurants.total_ratings');
                break;
            default:   // best match: names that START with the search words come first
                if ($term !== '') {
                    $query->orderByRaw('CASE WHEN restaurants.name LIKE ? THEN 0 ELSE 1 END', [$escaped.'%']);
                }
                $query->orderByDesc('restaurants.average_rating')->orderByDesc('restaurants.total_ratings');
        }
        $query->orderBy('restaurants.id');   // a stable order, so pages never repeat or skip rows

        $results = $query->paginate(12)->withQueryString();

        // Remember useful searches on the first page, including filter-only searches.
        if (auth()->check() && (int) $request->query('page', 1) === 1
            && ($term !== '' || $meaningfulFilters !== [])) {
            $this->remember((int) auth()->id(), $term !== '' ? $term : null, $searchFilters);
        }

        return view('search.index', [
            'results' => $results,
            'cuisines' => $cuisines,
            'states' => $states,
            'sorts' => self::SORTS,
            'halalOptions' => self::HALAL,
            'priceOptions' => self::PRICES,
            'ignoredSomething' => $ignoredSomething,
            'certifiedCount' => DB::table('restaurants')->where('halal_status', 'halal_certified')->count(),
            'chips' => $this->chips($params, $term),
            'recentSearches' => $this->recentSearches(),
            'sel' => ['halal' => $halal, 'vegetarian' => $vegetarian, 'michelin' => $michelin,
                'open24' => $open24, 'sort' => $sort],
            'term' => $term,
            'selectedRestaurants' => array_map('intval', $data['restaurants'] ?? []),
            'savedPreferenceFilters' => $this->savedPreferenceFilters($cuisines, $states),
        ]);
    }

    /** @param array<int, string> $cuisines
     * @param  array<int, string>  $states
     * @return array<string, array<int, string>|string|int>
     */
    private function savedPreferenceFilters(array $cuisines, array $states): array
    {
        if (! auth()->check() || ! DB::table('user_preferences')->where('user_id', auth()->id())->exists()) {
            return [];
        }

        $preferences = PreferenceReader::forUser((int) auth()->id());
        $filters = [];
        $preferredCuisines = array_values(array_intersect($preferences['cuisines'], $cuisines));
        if ($preferredCuisines !== []) {
            $filters['cuisine'] = $preferredCuisines;
        }
        if ($preferences['preferred_state'] !== null && in_array($preferences['preferred_state'], $states, true)) {
            $filters['state'] = $preferences['preferred_state'];
        }
        if ($preferences['budget_max'] >= 1 && $preferences['budget_max'] <= 1000) {
            $filters['max_price'] = (int) $preferences['budget_max'];
        }
        if ($preferences['halal_level'] !== 'any') {
            $filters['halal'] = $preferences['halal_level'];
        }
        if ($preferences['vegetarian']) {
            $filters['vegetarian'] = '1';
        }
        if ($preferences['prefer_michelin']) {
            $filters['michelin'] = '1';
        }

        return $filters;
    }

    /** One chip per active filter. Each links to the same search with that one filter removed. */
    private function chips(array $params, string $term): array
    {
        $without = function (string $key, $value = null) use ($params) {
            $p = $params;
            if ($value !== null && is_array($p[$key] ?? null)) {
                $p[$key] = array_values(array_diff($p[$key], [$value]));
                if (! $p[$key]) {
                    unset($p[$key]);
                }
            } else {
                unset($p[$key]);
            }

            return route('search', $p);
        };

        $chips = [];
        if ($term !== '') {
            $chips[] = ['label' => 'Search: '.$term, 'url' => $without('q')];
        }
        foreach ($params['cuisine'] ?? [] as $c) {
            $chips[] = ['label' => $c, 'url' => $without('cuisine', $c)];
        }
        if (isset($params['state'])) {
            $chips[] = ['label' => $params['state'], 'url' => $without('state')];
        }
        foreach ($params['price'] ?? [] as $p) {
            $chips[] = ['label' => self::PRICES[$p].' price', 'url' => $without('price', $p)];
        }
        if (isset($params['max_price'])) {
            $chips[] = ['label' => 'Up to RM'.$params['max_price'], 'url' => $without('max_price')];
        }
        if (isset($params['min_rating'])) {
            $chips[] = ['label' => $params['min_rating'].' stars and up', 'url' => $without('min_rating')];
        }
        if (isset($params['halal'])) {
            $chips[] = ['label' => self::HALAL[$params['halal']], 'url' => $without('halal')];
        }
        if (isset($params['vegetarian'])) {
            $chips[] = ['label' => 'Vegetarian', 'url' => $without('vegetarian')];
        }
        if (isset($params['michelin'])) {
            $chips[] = ['label' => 'MICHELIN', 'url' => $without('michelin')];
        }
        if (isset($params['open24'])) {
            $chips[] = ['label' => 'Open 24 hours', 'url' => $without('open24')];
        }

        return $chips;
    }

    /** Save a search (newest first), replacing an identical recent search, and keep the last 10. */
    private function remember(int $userId, ?string $term, array $filters): void
    {
        $existing = DB::table('search_history')->where('user_id', $userId)->get(['id', 'query', 'filters']);
        $duplicates = $existing->filter(function (object $search) use ($filters, $term): bool {
            $savedFilters = json_decode($search->filters ?? '[]', true) ?: [];

            return $search->query === $term && $savedFilters === $filters;
        })->pluck('id');

        if ($duplicates->isNotEmpty()) {
            DB::table('search_history')->where('user_id', $userId)->whereIn('id', $duplicates)->delete();
        }

        DB::table('search_history')->insert([
            'user_id' => $userId,
            'query' => $term,
            'filters' => $filters ? json_encode($filters) : null,
            'created_at' => now(),
        ]);

        $keep = DB::table('search_history')->where('user_id', $userId)->orderByDesc('id')->limit(10)->pluck('id');
        DB::table('search_history')->where('user_id', $userId)->whereNotIn('id', $keep)->delete();
    }

    private function recentSearches()
    {
        if (! auth()->check()) {
            return collect();
        }

        return DB::table('search_history')->where('user_id', auth()->id())
            ->orderByDesc('id')->limit(6)->get()
            ->map(function (object $search): array {
                $filters = json_decode($search->filters ?? '[]', true) ?: [];
                $parameters = $filters;
                if ($search->query !== null && $search->query !== '') {
                    $parameters['q'] = $search->query;
                }

                return [
                    'label' => $this->searchLabel($search->query, $filters),
                    'url' => route('search', $parameters),
                ];
            });
    }

    private function searchLabel(?string $term, array $filters): string
    {
        if ($term !== null && $term !== '') {
            return $term;
        }

        $labels = [];
        foreach ($filters['cuisine'] ?? [] as $cuisine) {
            $labels[] = $cuisine;
        }
        if (! empty($filters['state'])) {
            $labels[] = $filters['state'];
        }
        foreach ($filters['price'] ?? [] as $price) {
            $labels[] = self::PRICES[$price] ?? ucfirst($price);
        }
        if (isset($filters['max_price'])) {
            $labels[] = 'Up to RM'.$filters['max_price'];
        }
        if (isset($filters['min_rating'])) {
            $labels[] = $filters['min_rating'].' stars and up';
        }
        if (isset($filters['halal'])) {
            $labels[] = self::HALAL[$filters['halal']] ?? 'Halal preference';
        }
        if (isset($filters['vegetarian'])) {
            $labels[] = 'Vegetarian';
        }
        if (isset($filters['michelin'])) {
            $labels[] = 'MICHELIN';
        }
        if (isset($filters['open24'])) {
            $labels[] = 'Open 24 hours';
        }

        return implode(' · ', $labels) ?: 'Filtered restaurants';
    }
}
