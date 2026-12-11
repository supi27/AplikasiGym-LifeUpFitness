<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSession
{
    private const GUARDS = ['admin', 'trainer', 'member'];

    public function handle(Request $request, Closure $next): Response
    {
        $currentSessionId = $request->session()->getId();

        foreach (self::GUARDS as $guard) {
            if (! Auth::guard($guard)->check()) {
                continue;
            }

            $user = Auth::guard($guard)->user();
            $freshSessionId = $user->fresh()?->active_session_id;

            if (! empty($freshSessionId) && $freshSessionId !== $currentSessionId) {
                Auth::guard($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'reason' => 'logged_in_elsewhere',
                        'message' => 'Akun Anda telah login di perangkat lain. Sesi di perangkat ini otomatis diakhiri.',
                    ], 401);
                }

                return redirect()
                    ->route('home', ['modal' => 'login', 'reason' => 'logged_in_elsewhere'])
                    ->with('single_session_logout', 'Akun Anda telah login di perangkat lain. Sesi di perangkat ini otomatis diakhiri.');
            }
        }

        return $next($request);
    }
}
