<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use App\Services\PreferenceReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PreferenceController extends Controller
{
    public const BUDGETS = [15, 25, 40, 50, 80, 200];
    public const SPICE = ['none', 'mild', 'medium', 'hot'];

    public function edit(EngineClient $engine)
    {
        try {
            $options = $engine->options();
        } catch (\Throwable $e) {
            report($e);
            $options = null;          // the page explains that the service is not running
        }

        return view('preferences.edit', [
            'options'        => $options,
            'prefs'          => PreferenceReader::forUser(auth()->id()),
            'budgets'        => self::BUDGETS,
            'spiceLevels'    => self::SPICE,
            'certifiedCount' => DB::table('restaurants')->where('halal_status', 'halal_certified')->count(),
        ]);
    }

    public function update(Request $request, EngineClient $engine): RedirectResponse
    {
        try {
            $options = $engine->options();
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors([
                'engine' => 'The recommendation service is not running, so preferences cannot be saved right now.',
            ]);
        }

        $data = $request->validate([
            'cuisines'        => ['nullable', 'array', 'max:10'],
            'cuisines.*'      => ['string', Rule::in($options['cuisines'])],
            'budget_max'      => ['required', 'integer', Rule::in(self::BUDGETS)],
            'preferred_state' => ['nullable', 'string', Rule::in($options['states'])],
            'spice_tolerance' => ['required', Rule::in(self::SPICE)],
        ]);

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

        // Always the logged-in user's own row, never an id sent by the browser.
        DB::table('user_preferences')->updateOrInsert(
            ['user_id' => auth()->id()],
            [
                'cuisine_types'         => json_encode(array_values($data['cuisines'] ?? [])),
                'dietary_requirements'  => json_encode($request->boolean('requires_halal') ? ['halal'] : []),
                'budget_min'            => 0,
                'budget_max'            => $data['budget_max'],
                'spice_tolerance'       => $data['spice_tolerance'],
                'preferred_location_id' => $locationId,
                'updated_at'            => now(),
            ]
        );

        return redirect()->route('recommendations')->with('status', 'Preferences saved.');
    }
}