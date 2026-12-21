<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Shared by the first-time questionnaire and the Preferences page, so both save exactly the same way. */
class PreferenceSaver
{
    public const BUDGETS = [15, 25, 40, 50, 80, 200];
    public const SPICE = ['none', 'mild', 'medium', 'hot'];
    public const MAX_CUISINES = 5;
    private const HIDDEN_CUISINES = ['Other', 'Vegetarian'];   // "Other" means nothing; vegetarian has its own switch

    /** Everything the form needs to draw itself. */
    public function formData(int $userId): array
    {
        $cuisines = collect($this->cuisines())
            ->reject(fn ($c) => in_array($c, self::HIDDEN_CUISINES, true))->values()->all();

        $active = fn () => DB::table('restaurants')->where('is_active', 1);

        return [
            'cuisines'            => $cuisines,
            'states'              => $this->states(),
            'prefs'               => PreferenceReader::forUser($userId),
            'budgets'             => self::BUDGETS,
            'spiceLevels'         => self::SPICE,
            'maxCuisines'         => self::MAX_CUISINES,
            'certifiedCount'      => $active()->where('halal_status', 'halal_certified')->count(),
            'vegetarianCount'     => $active()->where('saji_halal_label', 'vegetarian')->count(),
            'muslimFriendlyCount' => $active()->where(function ($q) {
                $q->where('halal_status', 'halal_certified')->orWhere(function ($q2) {
                    $q2->whereIn('saji_halal_label', ['halal', 'pengusaha-muslim'])->where('halal_status', '!=', 'not_halal');
                });
            })->count(),
        ];
    }

    /** Validate the submitted form and save it as the user's preferences. */
    public function saveFromRequest(Request $request, int $userId): void
    {
        $data = $request->validate([
            'cuisines'        => ['nullable', 'array', 'max:'.self::MAX_CUISINES],
            'cuisines.*'      => ['string', Rule::in($this->cuisines())],
            'halal_level'     => ['required', Rule::in(['any', 'muslim_friendly', 'certified'])],
            'budget_max'      => ['required', 'integer', Rule::in(self::BUDGETS)],
            'preferred_state' => ['nullable', 'string', Rule::in($this->states())],
            'spice_tolerance' => ['required', Rule::in(self::SPICE)],
        ]);

        // Dietary needs are stored as a list of tags
        $tags = [];
        if ($data['halal_level'] === 'certified') {
            $tags[] = 'halal_certified';
        } elseif ($data['halal_level'] === 'muslim_friendly') {
            $tags[] = 'muslim_friendly';
        }
        if ($request->boolean('vegetarian')) {
            $tags[] = 'vegetarian';
        }

        // We store a location row, so pick the busiest location in the chosen state.
        $locationId = null;
        if (! empty($data['preferred_state'])) {
            $locationId = DB::table('restaurants')
                ->join('locations', 'locations.id', '=', 'restaurants.location_id')
                ->where('locations.state', $data['preferred_state'])
                ->where('restaurants.is_active', 1)
                ->groupBy('restaurants.location_id')
                ->orderByRaw('COUNT(*) DESC')
                ->value('restaurants.location_id');
        }

        DB::table('user_preferences')->updateOrInsert(
            ['user_id' => $userId],
            [
                'cuisine_types'         => json_encode(array_values($data['cuisines'] ?? [])),
                'dietary_requirements'  => json_encode($tags),
                'budget_min'            => 0,
                'budget_max'            => $data['budget_max'],
                'spice_tolerance'       => $data['spice_tolerance'],
                'prefer_michelin'       => $request->boolean('prefer_michelin') ? 1 : 0,
                'preferred_location_id' => $locationId,
                'updated_at'            => now(),
            ]
        );
    }

    private function cuisines(): array
    {
        return DB::table('restaurants')->where('is_active', 1)->distinct()->orderBy('cuisine_type')->pluck('cuisine_type')->all();
    }

    private function states(): array
    {
        return DB::table('locations')
            ->join('restaurants', 'restaurants.location_id', '=', 'locations.id')
            ->where('restaurants.is_active', 1)->distinct()->orderBy('locations.state')->pluck('locations.state')->all();
    }
}