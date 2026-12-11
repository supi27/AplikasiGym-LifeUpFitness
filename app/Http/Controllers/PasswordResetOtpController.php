<?php

namespace App\Http\Controllers;

use App\Mail\PasswordBerhasilDiubahMail;
use App\Mail\ResetPasswordOtpMail;
use App\Models\Admin;
use App\Models\Member;
use App\Models\PasswordResetOtp;
use App\Models\Trainer;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PasswordResetOtpController extends Controller
{
    public function requestOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
        ], [
            'identifier.required' => 'Masukkan Username (ID) atau Email akun Anda.',
        ]);

        $account = $this->findAccount($validated['identifier']);
        if (! $account) {
            return response()->json([
                'ok' => false,
                'message' => 'Akun dengan Username atau Email tersebut tidak ditemukan.',
            ], 404);
        }

        if (empty($account->email) && empty($account->no_hp)) {
            return response()->json([
                'ok' => false,
                'message' => 'Akun ini belum memiliki Email atau No WhatsApp terdaftar. Hubungi Admin untuk reset manual.',
            ], 422);
        }

        // Nonaktifkan OTP lama yang belum terpakai
        PasswordResetOtp::where('role', $account->role)
            ->where('account_id', $account->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = 10;

        PasswordResetOtp::create([
            'role' => $account->role,
            'account_id' => $account->id,
            'username' => $account->username,
            'email' => $account->email,
            'no_hp' => $account->no_hp,
            'otp_hash' => Hash::make($otpCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ]);

        $channels = [];

        if (! empty($account->email)) {
            try {
                Mail::to($account->email)->send(new ResetPasswordOtpMail(
                    namaLengkap: $account->nama_lengkap,
                    username: $account->username,
                    otpCode: $otpCode,
                    expiryMinutes: $expiryMinutes,
                ));
                $channels[] = 'Email ('.$this->maskEmail($account->email).')';
            } catch (Throwable $e) {
                Log::warning('Gagal kirim email OTP reset password: '.$e->getMessage(), [
                    'username' => $account->username,
                ]);
            }
        }

        if (! empty($account->no_hp)) {
            try {
                app(WhatsAppService::class)->send(
                    $account->no_hp,
                    'Kode OTP Reset Password',
                    "Halo {$account->nama_lengkap} ({$account->username}), kode OTP reset password Anda adalah *{$otpCode}*. Berlaku {$expiryMinutes} menit. Jangan bagikan kode ini kepada siapa pun."
                );
                $channels[] = 'WhatsApp ('.$this->maskPhone($account->no_hp).')';
            } catch (Throwable $e) {
                Log::warning('Gagal kirim WA OTP reset password: '.$e->getMessage(), [
                    'username' => $account->username,
                ]);
            }
        }

        $payload = [
            'ok' => true,
            'username' => $account->username,
            'message' => 'Kode OTP 6 digit telah dikirim ke '.implode(' & ', $channels).'. Berlaku 10 menit.',
        ];

        // Pada mode sandbox/log lokal tanpa SMTP aktif, bantu uji coba dengan menampilkan OTP demo
        if (config('services.payment.sandbox_mode', false) && config('mail.default') === 'log') {
            $payload['demo_otp'] = $otpCode;
        }

        return response()->json($payload);
    }

    public function verifyAndReset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'otp.required' => 'Kode OTP 6 digit wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $account = $this->findAccount($validated['identifier']);
        if (! $account) {
            return response()->json([
                'ok' => false,
                'message' => 'Akun tidak ditemukan.',
            ], 404);
        }

        $record = PasswordResetOtp::where('role', $account->role)
            ->where('account_id', $account->id)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode OTP sudah kedaluwarsa atau belum diminta. Silakan kirim ulang OTP.',
            ], 422);
        }

        if ($record->attempts >= 5) {
            $record->update(['used_at' => now()]);

            return response()->json([
                'ok' => false,
                'message' => 'Terlalu banyak percobaan OTP salah. Silakan minta kode OTP baru.',
            ], 429);
        }

        if (! Hash::check($validated['otp'], $record->otp_hash)) {
            $record->increment('attempts');

            return response()->json([
                'ok' => false,
                'message' => 'Kode OTP tidak sesuai. Sisa percobaan: '.max(0, 5 - $record->attempts).'.',
            ], 422);
        }

        $account->password = $validated['password'];
        $account->save();
        $record->update(['used_at' => now()]);

        if (! empty($account->email)) {
            try {
                Mail::to($account->email)->send(new PasswordBerhasilDiubahMail(
                    namaLengkap: $account->nama_lengkap,
                    username: $account->username,
                    metode: 'Lupa Password (Verifikasi OTP 6 Digit)',
                    waktuWita: now()->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i').' WITA',
                ));
            } catch (Throwable $e) {
                Log::warning('Gagal kirim email konfirmasi reset password OTP: '.$e->getMessage(), [
                    'username' => $account->username,
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'username' => $account->username,
            'message' => "Password akun {$account->username} berhasil diperbarui! Silakan login dengan password baru Anda.",
        ]);
    }

    private function findAccount(string $identifier): ?Authenticatable
    {
        $clean = trim($identifier);
        $lower = strtolower($clean);
        $upper = strtoupper($clean);

        foreach ([Member::class, Trainer::class, Admin::class] as $modelClass) {
            $found = $modelClass::query()
                ->whereRaw('UPPER(username) = ?', [$upper])
                ->orWhereRaw('LOWER(email) = ?', [$lower])
                ->first();

            if ($found) {
                return $found;
            }
        }

        return null;
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = substr($local, 0, min(2, strlen($local)));

        return $visible.str_repeat('*', max(2, strlen($local) - strlen($visible))).'@'.$domain;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? $phone;
        if (strlen($digits) <= 6) {
            return $digits;
        }

        return substr($digits, 0, 4).str_repeat('*', strlen($digits) - 7).substr($digits, -3);
    }
}
