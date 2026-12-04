<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        // 1. Immediately evict disabled accounts
        if ($user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'disabled' => true,
                    'redirect' => route('admin.login'),
                    'message'  => 'This account has been disabled by the owner.',
                ], 403);
            }

            return redirect()->route('admin.login')
                ->withErrors(['pin' => 'This staff account is currently disabled by the owner.']);
        }

        // 2. Enforce idle session timeout (default 8 hours / 480 minutes)
        $maxIdleSeconds = max(60, (int) config('session.lifetime', 480) * 60);
        $nowTs = now()->timestamp;
        $lastActivity = (int) $request->session()->get('admin_last_activity_at', 0);

        if ($lastActivity > 0 && ($nowTs - $lastActivity) >= $maxIdleSeconds) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $expiredMessage = __('admin.login.session_expired');

            if ($request->expectsJson()) {
                return response()->json([
                    'expired'  => true,
                    'redirect' => route('admin.login', ['expired' => 1]),
                    'message'  => $expiredMessage,
                ], 401);
            }

            return redirect()->route('admin.login', ['expired' => 1])
                ->with('session_expired', $expiredMessage);
        }

        // Background live-sync polls must NOT extend the idle inactivity clock
        if ($lastActivity === 0 || !$request->routeIs('admin.bookings.live_sync')) {
            $request->session()->put('admin_last_activity_at', $nowTs);
        }

        return $next($request);
    }
}
