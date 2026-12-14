<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SearchController extends Controller
{
    public const SORTS = [
        'relevance'  => 'Best match',
        'rating'     => 'Highest rated',
        'price_low'  => 'Price: low to high',
        'price_high' => 'Price: high to low',
        'name'       => 'Name A to Z',
    ];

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
            'q'          => ['nullable', 'string', 'max:100'],
            'cuisine'    => ['nullable', 'array'],
            'cuisine.*'  => ['string', Rule::in($cuisines)],
            'state'      => ['nullable', 'string', Rule::in($states)],
            'price'      => ['nullable', 'array'],
            'price.*'    => ['string', Rule::in(['budget', 'moderate', 'expensive'])],
            'max_price'  => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
            'sort'       => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);
        $data = $validator->valid();
        $ignoredSomething = $validator->fails();

        $term = trim((string) ($data['q'] ?? ''));
        $escaped = addcslashes($term, '%_\\');       // so a typed % or _ is not treated as a wildcard

        $query = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.is_active', 1)
            ->select(
                'restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'restaurants.price_range',
                'restaurants.avg_price', 'restaurants.halal_status', 'restaurants.average_rating',
                'restaurants.total_ratings', 'restaurants.michelin', 'locations.city', 'locations.state'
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
        if ($request->boolean('halal')) {
            $query->where('restaurants.halal_status', 'halal_certified');
        }
        if (! empty($data['max_price'])) {
            $query->where('restaurants.avg_price', '<=', $data['max_price']);
        }
        if (! empty($data['min_rating'])) {
            $query->where('restaurants.total_ratings', '>=', 1)
                  ->where('restaurants.average_rating', '>=', $data['min_rating']);
        }

        $sort = $data['sort'] ?? 'relevance';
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

        return view('search.index', [
            'results'          => $results,
            'cuisines'         => $cuisines,
            'states'           => $states,
            'sorts'            => self::SORTS,
            'ignoredSomething' => $ignoredSomething,
            'certifiedCount'   => DB::table('restaurants')->where('halal_status', 'halal_certified')->count(),
        ]);
    }
}