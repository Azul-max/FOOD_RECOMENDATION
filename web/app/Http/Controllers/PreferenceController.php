<?php

namespace App\Http\Controllers;

use App\Services\PreferenceSaver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function edit(PreferenceSaver $saver)
    {
        return view('preferences.edit', $saver->formData(auth()->id()));
    }

    public function update(Request $request, PreferenceSaver $saver): RedirectResponse
    {
        $saver->saveFromRequest($request, auth()->id());

        return redirect()->route('recommendations')->with('status', 'Preferences saved.');
    }
}