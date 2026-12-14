<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show()
    {
        $userId = auth()->id();

        return view('profile.show', [
            'stats' => [
                'ratings'    => DB::table('ratings')->where('user_id', $userId)->count(),
                'favourites' => DB::table('favourites')->where('user_id', $userId)->count(),
                'sessions'   => DB::table('recommendations')->where('user_id', $userId)->distinct()->count('session_id'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('profile', [
            'name'        => ['required', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'username'    => ['required', 'string', 'min:3', 'max:50', 'alpha_dash',
                              Rule::unique('users', 'username')->ignore(auth()->id())],
        ]);

        // Only ever the logged-in user's own row
        DB::table('users')->where('id', auth()->id())->update([
            'name'        => trim($data['name']),
            'nationality' => $data['nationality'] ?? null,
            'username'    => $data['username'],
            'updated_at'  => now(),
        ]);

        return redirect()->route('profile.show')->with('status', 'Your profile was updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password',
                                   Password::min(8)->letters()->numbers()],
        ]);

        DB::table('users')->where('id', auth()->id())->update([
            'password'   => Hash::make($data['password']),
            'updated_at' => now(),
        ]);
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('status', 'Your password was changed.');
    }
}