<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PreferenceReader
{
    /** The user's saved preferences, in the shape the recommendation engine expects. */
    public static function forUser(int $userId): array
    {
        $row = DB::table('user_preferences')->where('user_id', $userId)->first();

        $state = null;
        if ($row && $row->preferred_location_id) {
            $state = DB::table('locations')->where('id', $row->preferred_location_id)->value('state');
        }

        $cuisines = $row ? (json_decode($row->cuisine_types ?? '[]', true) ?: []) : [];
        $tags     = $row ? (json_decode($row->dietary_requirements ?? '[]', true) ?: []) : [];

        // "halal" is the older yes/no setting and means certified
        $level = (in_array('halal_certified', $tags, true) || in_array('halal', $tags, true)) ? 'certified'
               : (in_array('muslim_friendly', $tags, true) ? 'muslim_friendly' : 'any');

        return [
            'cuisines'        => array_values($cuisines),
            'budget_max'      => $row ? (float) $row->budget_max : 50.0,
            'preferred_state' => $state,
            'halal_level'     => $level,
            'requires_halal'  => $level === 'certified',
            'vegetarian'      => in_array('vegetarian', $tags, true),
            'prefer_michelin' => $row ? (bool) ($row->prefer_michelin ?? false) : false,
            'spice_tolerance' => $row->spice_tolerance ?? 'mild',
        ];
    }
}