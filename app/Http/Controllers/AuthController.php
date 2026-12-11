<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\TentangKami;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const GUARDS = ['admin', 'trainer', 'member'];

    public function index(Request $request): View|RedirectResponse
    {
        foreach (self::GUARDS as $guard) {
            if (Auth::guard($guard)->check()) {
                return redirect()->to(Auth::guard($guard)->user()->dashboard_route);
            }
        }

        $pakets = Paket::with(['jadwalKelas' => function ($query) {
            $query->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
                ->orderBy('jam_mulai');
        }])->where('aktif', true)->orderBy('harga')->get();
        $tentangKami = TentangKami::first();
        $waAdminUrl = WhatsAppService::chatUrl(
            $tentangKami?->kontak,
            'Halo Admin Lifeup Fitness, saya ingin bertanya mengenai informasi gym & pendaftaran member.'
        );
        $initialModal = $request->query('modal', '');

        return view('welcome', compact('pakets', 'tentangKami', 'waAdminUrl', 'initialModal'));
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $username = strtoupper(trim($credentials['username']));
        $throttleKey = strtolower($username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $msg = "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 429);
            }

            return back()->withErrors(['login' => $msg])->withInput($request->only('username'));
        }

        // Prioritaskan guard sesuai prefiks kode peran (ADM, TR, MR)
        $orderedGuards = match (true) {
            str_starts_with($username, 'ADM') => ['admin', 'trainer', 'member'],
            str_starts_with($username, 'TR') => ['trainer', 'admin', 'member'],
            str_starts_with($username, 'MR') => ['member', 'trainer', 'admin'],
            default => self::GUARDS,
        };

        $authenticatedGuard = null;
        foreach ($orderedGuards as $guard) {
            if (Auth::guard($guard)->attempt(['username' => $username, 'password' => $credentials['password']])) {
                $authenticatedGuard = $guard;
                break;
            }
        }

        if (! $authenticatedGuard) {
            RateLimiter::hit($throttleKey, 60);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Username atau password salah'], 422);
            }

            return back()
                ->withErrors(['login' => 'Username atau password salah'])
                ->withInput($request->only('username'));
        }

        // Pastikan hanya 1 guard yang aktif dalam sesi ini
        foreach (self::GUARDS as $guard) {
            if ($guard !== $authenticatedGuard && Auth::guard($guard)->check()) {
                Auth::guard($guard)->logout();
            }
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', time());
        $request->session()->flash('fresh_login', true);

        // Kunci 1 akun = 1 device aktif (Admin, Trainer, Member): simpan ID sesi baru.
        // Biarkan middleware EnsureSingleSession mengeluarkan perangkat lama secara bersih
        // agar perangkat lama otomatis diarahkan ke halaman welcome + pesan login perangkat lain.
        $loggedInUser = Auth::guard($authenticatedGuard)->user();
        $newSessionId = $request->session()->getId();
        $loggedInUser->forceFill(['active_session_id' => $newSessionId])->save();

        if (in_array($authenticatedGuard, ['trainer', 'member'], true)) {
            $request->session()->flash('show_auto_logout_notice', true);
        }

        $redirectUrl = $loggedInUser->dashboard_route;

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->intended($redirectUrl);
    }

    public function logout(Request $request): RedirectResponse
    {
        $currentSessionId = $request->session()->getId();

        foreach (self::GUARDS as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();
                if ($user->active_session_id === $currentSessionId) {
                    $user->forceFill(['active_session_id' => null])->save();
                }
                Auth::guard($guard)->logout();
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar.');
    }
}
