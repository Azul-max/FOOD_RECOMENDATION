<?php

namespace App\Http\Controllers;

use App\Services\PreferenceReader;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantComparisonController extends Controller
{
    public function index(Request $request): View
    {
        $validated = Validator::make($request->query(), [
            'restaurants' => ['required', 'array', 'min:2', 'max:3'],
            'restaurants.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('restaurants', 'id')->where(fn (Builder $query): Builder => $query->where('is_active', 1)),
            ],
        ], [
            'restaurants.required' => 'Choose two or three restaurants to compare.',
            'restaurants.min' => 'Choose at least two restaurants to compare.',
            'restaurants.max' => 'You can compare up to three restaurants at a time.',
            'restaurants.*.distinct' => 'Each restaurant can only appear once in a comparison.',
            'restaurants.*.exists' => 'One of those restaurants is no longer available. Choose active restaurants from Explore.',
        ])->validate();

        $restaurantIds = array_map('intval', $validated['restaurants']);
        $displayOrder = array_flip($restaurantIds);
        $restaurants = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->whereIn('restaurants.id', $restaurantIds)
            ->where('restaurants.is_active', 1)
            ->get([
                'restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'restaurants.price_range',
                'restaurants.avg_price', 'restaurants.halal_status', 'restaurants.halal_source',
                'restaurants.saji_halal_label', 'restaurants.michelin', 'restaurants.average_rating',
                'restaurants.total_ratings', 'restaurants.operating_hours', 'restaurants.is_24h',
                'locations.city', 'locations.state',
            ])
            ->sortBy(fn (object $restaurant): int => $displayOrder[(int) $restaurant->id])
            ->values();

        $preferences = $this->preferencesForCurrentUser();
        $restaurants = $restaurants->map(function (object $restaurant) use ($preferences): object {
            $fit = $this->preferenceFit($restaurant, $preferences);
            $restaurant->fit_score = $fit['score'];
            $restaurant->fit_reasons = $fit['reasons'];

            return $restaurant;
        });

        $bestMatch = $this->bestMatch($restaurants);
        $menuItems = DB::table('menu_items')
            ->whereIn('restaurant_id', $restaurantIds)
            ->orderBy('food_name')
            ->get(['restaurant_id', 'food_name', 'food_price'])
            ->groupBy('restaurant_id');

        $savedRestaurantIds = auth()->check()
            ? DB::table('favourites')->where('user_id', auth()->id())
                ->whereIn('restaurant_id', $restaurantIds)->pluck('restaurant_id')->map(fn (mixed $id): int => (int) $id)->all()
            : [];

        return view('comparison.index', [
            'restaurants' => $restaurants,
            'menuItems' => $menuItems,
            'savedRestaurantIds' => $savedRestaurantIds,
            'bestMatchId' => $bestMatch?->id,
            'hasPreferenceFit' => $restaurants->contains(fn (object $restaurant): bool => $restaurant->fit_score !== null),
        ]);
    }

    private function preferencesForCurrentUser(): ?array
    {
        if (! auth()->check() || ! DB::table('user_preferences')->where('user_id', auth()->id())->exists()) {
            return null;
        }

        return PreferenceReader::forUser((int) auth()->id());
    }

    /** @return array{score: int|null, reasons: array<int, string>} */
    private function preferenceFit(object $restaurant, ?array $preferences): array
    {
        if ($preferences === null) {
            return ['score' => null, 'reasons' => []];
        }

        $criteria = [];
        if ($preferences['cuisines'] !== []) {
            $criteria[] = [
                'matched' => in_array($restaurant->cuisine_type, $preferences['cuisines'], true),
                'weight' => 3,
                'reason' => 'Cuisine you like',
            ];
        }
        if ($restaurant->avg_price !== null) {
            $criteria[] = [
                'matched' => (float) $restaurant->avg_price <= $preferences['budget_max'],
                'weight' => 2,
                'reason' => 'Within your budget',
            ];
        }
        if ($preferences['preferred_state'] !== null) {
            $criteria[] = [
                'matched' => $restaurant->state === $preferences['preferred_state'],
                'weight' => 1,
                'reason' => 'In your preferred state',
            ];
        }
        if ($preferences['halal_level'] !== 'any') {
            $isHalalFit = $preferences['halal_level'] === 'certified'
                ? $restaurant->halal_status === 'halal_certified'
                : ($restaurant->halal_status === 'halal_certified'
                    || (in_array($restaurant->saji_halal_label, ['halal', 'pengusaha-muslim'], true)
                        && $restaurant->halal_status !== 'not_halal'));
            $criteria[] = ['matched' => $isHalalFit, 'weight' => 3, 'reason' => 'Fits your halal preference'];
        }
        if ($preferences['vegetarian']) {
            $criteria[] = [
                'matched' => $restaurant->saji_halal_label === 'vegetarian',
                'weight' => 3,
                'reason' => 'Vegetarian option',
            ];
        }
        if ($preferences['prefer_michelin']) {
            $criteria[] = [
                'matched' => $restaurant->michelin !== null,
                'weight' => 1,
                'reason' => 'MICHELIN-recognised',
            ];
        }

        $totalWeight = array_sum(array_column($criteria, 'weight'));
        if ($totalWeight === 0) {
            return ['score' => null, 'reasons' => []];
        }

        $matchedWeight = array_sum(array_map(
            fn (array $criterion): int => $criterion['matched'] ? $criterion['weight'] : 0,
            $criteria
        ));

        return [
            'score' => (int) round($matchedWeight / $totalWeight * 100),
            'reasons' => array_values(array_map(
                fn (array $criterion): string => $criterion['reason'],
                array_filter($criteria, fn (array $criterion): bool => $criterion['matched'])
            )),
        ];
    }

    private function bestMatch(Collection $restaurants): ?object
    {
        $bestMatch = null;
        foreach ($restaurants as $restaurant) {
            if ($restaurant->fit_score !== null && $restaurant->fit_score > 0
                && ($bestMatch === null || $restaurant->fit_score > $bestMatch->fit_score)) {
                $bestMatch = $restaurant;
            }
        }

        return $bestMatch;
    }
}
