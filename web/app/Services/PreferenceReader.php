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
        $dietary  = $row ? (json_decode($row->dietary_requirements ?? '[]', true) ?: []) : [];

        return [
            'cuisines'        => array_values($cuisines),
            'budget_max'      => $row ? (float) $row->budget_max : 50.0,
            'preferred_state' => $state,
            'requires_halal'  => in_array('halal', $dietary, true),
            'spice_tolerance' => $row->spice_tolerance ?? 'mild',
        ];
    }
}