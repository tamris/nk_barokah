<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 60;

    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('admin.bookings.index');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        if ($request->has('pin')) {
            $request->merge(['pin' => trim((string) $request->input('pin'))]);
        }

        $isPinMode = $request->filled('pin') || (!$request->filled('email') && !$request->filled('password'));
        $throttleKey = 'admin-login:' . ($request->ip() ?: 'unknown');

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = max(1, RateLimiter::availableIn($throttleKey));
            $errorField = $isPinMode ? 'pin' : 'email';

            $response = back()->withErrors([
                $errorField => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);

            return $isPinMode ? $response : $response->onlyInput('email');
        }

        // 1. PIN-based login (Fast 6-digit access for Owner & Field Coordinator)
        if ($isPinMode) {
            $request->validate([
                'pin' => ['required', 'string', 'digits:6'],
            ], [
                'pin.required' => 'Please enter your 6-digit PIN to sign in.',
                'pin.digits'   => 'PIN must be exactly 6 digits.',
            ]);

            $inputPin = (string) $request->input('pin');

            $users = User::all();
            $matchedUser = null;
            $matchedDisabledUser = false;

            foreach ($users as $user) {
                if ($user->pin && Hash::check($inputPin, $user->pin)) {
                    if ($user->is_active === false) {
                        $matchedDisabledUser = true;
                        continue;
                    }
                    $matchedUser = $user;
                    break;
                }
            }

            // Bootstrap fallback ONLY when default owner has no PIN set yet
            if (!$matchedUser && !$matchedDisabledUser && $inputPin === '123456') {
                $owner = User::where('email', 'owner@nkbarokah.com')->first();
                if ($owner && $owner->is_active !== false && empty($owner->pin)) {
                    $owner->pin = '123456';
                    $owner->save();
                    $matchedUser = $owner;
                }
            }

            if ($matchedUser) {
                RateLimiter::clear($throttleKey);
                Auth::login($matchedUser, false);
                $request->session()->regenerate();
                $request->session()->put('admin_last_activity_at', now()->timestamp);

                return redirect()->intended(route('admin.bookings.index'))
                    ->with('success', 'Welcome back, ' . $matchedUser->name . '!');
            }

            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            if ($matchedDisabledUser) {
                return back()->withErrors([
                    'pin' => 'This staff account is currently disabled by the owner.',
                ]);
            }

            return back()->withErrors([
                'pin' => 'The 6-digit PIN entered is incorrect.',
            ]);
        }

        // 2. Fallback Email & Password Login
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $candidate = User::where('email', $credentials['email'])->first();
        if ($candidate && $candidate->is_active === false) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            return back()->withErrors([
                'email' => 'This staff account is currently disabled by the owner.',
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, false)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $request->session()->put('admin_last_activity_at', now()->timestamp);

            return redirect()->intended(route('admin.bookings.index'))
                ->with('success', 'Welcome back, ' . Auth::user()->name . '!');
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'You have been logged out successfully.');
    }
}
