<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 3;   // lock the account after this many wrong passwords
    private const LOCK_MINUTES = 15;

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'username'    => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        // Create the user AND their default preferences together, or neither.
        $user = DB::transaction(function () use ($data) {
            $user = new User();
            $user->name = trim($data['name']);
            $user->username = $data['username'];
            $user->email = $data['email'];
            $user->nationality = $data['nationality'] ?? null;
            $user->password = Hash::make($data['password']);   // bcrypt hash, never plain text
            $user->save();

            DB::table('user_preferences')->insert([
                'user_id'         => $user->id,
                'budget_min'      => 0,
                'budget_max'      => 50,
                'spice_tolerance' => 'mild',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('preferences.edit')->with('status', 'Welcome! Your account has been created. Tell us what you like.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // 1. Is the account locked?
        if ($user && $user->locked_until && Carbon::parse($user->locked_until)->isFuture()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds(Carbon::parse($user->locked_until), false) / 60));
            return $this->lockedMessage($minutes);
        }

        // 2. Wrong email or wrong password: the same message for both, so attackers
        //    cannot find out which email addresses have accounts.
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($user) {
                $failed = (int) $user->failed_attempts + 1;
                if ($failed >= self::MAX_FAILED_ATTEMPTS) {
                    $user->forceFill([
                        'failed_attempts' => 0,
                        'locked_until'    => now()->addMinutes(self::LOCK_MINUTES)->toDateTimeString(),
                    ])->save();
                    return $this->lockedMessage(self::LOCK_MINUTES);
                }
                $user->forceFill(['failed_attempts' => $failed])->save();
            }
            return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
        }

        // 3. Correct password, but the administrator suspended the account
        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'This account has been suspended. Please contact the administrator.'])
                ->onlyInput('email');
        }

        // 4. Success
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();   // protects against session fixation
        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until'    => null,
            'last_login'      => now()->toDateTimeString(),
        ])->save();

        return redirect()->intended($user->role === 'admin' ? route('admin.dashboard') : route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been logged out.');
    }

    private function lockedMessage(int $minutes): RedirectResponse
    {
        return back()
            ->withErrors(['email' => "Too many failed attempts. Please try again in {$minutes} minute(s)."])
            ->onlyInput('email');
    }
}