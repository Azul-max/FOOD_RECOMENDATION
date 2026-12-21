<?php

namespace App\Http\Controllers;

use App\Services\PreferenceSaver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OnboardingController extends Controller
{
    public function show(PreferenceSaver $saver)
    {
        // The questionnaire is for first-time users only. Everyone else changes preferences in Settings.
        if (auth()->user()->onboarded_at) {
            return redirect()->route('preferences.edit');
        }

        return view('onboarding.show', $saver->formData(auth()->id()));
    }

    public function store(Request $request, PreferenceSaver $saver): RedirectResponse
    {
        $saver->saveFromRequest($request, auth()->id());
        $this->markDone();

        return redirect()->route('recommendations')
            ->with('status', 'Your food profile is ready. Here are your first recommendations.');
    }

    public function skip(): RedirectResponse
    {
        $this->markDone();

        return redirect()->route('home')
            ->with('status', 'No problem. You can set your preferences any time under Profile.');
    }

    private function markDone(): void
    {
        DB::table('users')->where('id', auth()->id())->update(['onboarded_at' => now(), 'updated_at' => now()]);
    }
}