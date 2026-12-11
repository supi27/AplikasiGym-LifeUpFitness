<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckInactivityTimeout
{
    private const TIMEOUT_SECONDS = 600; // 10 menit

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && in_array($user->role, ['trainer', 'member'], true)) {
            $lastActivity = (int) $request->session()->get('last_activity_at', 0);
            $now = time();

            if ($lastActivity > 0 && ($now - $lastActivity) >= self::TIMEOUT_SECONDS) {
                foreach (['admin', 'trainer', 'member'] as $guard) {
                    if (Auth::guard($guard)->check()) {
                        Auth::guard($guard)->logout();
                    }
                }
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson() || $request->header('X-Realtime-Poll') === '1') {
                    return response()->json([
                        'expired' => true,
                        'message' => 'Sesi Anda berakhir karena tidak ada aktivitas selama 10 menit.',
                        'redirect' => route('home'),
                    ], 401);
                }

                return redirect()->route('home')
                    ->with('inactivity_logout', 'Sesi Anda telah berakhir otomatis karena tidak ada aktivitas selama 10 menit. Silakan login kembali.');
            }

            if ($request->header('X-Realtime-Poll') !== '1') {
                $request->session()->put('last_activity_at', $now);
            }
        }

        return $next($request);
    }
}
