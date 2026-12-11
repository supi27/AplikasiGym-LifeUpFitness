<?php

namespace App\Notifications;

use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GymNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $judul,
        public readonly string $pesan,
        public readonly string $kategori = 'umum',
        public readonly ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        // Kirim otomatis ke WhatsApp masing-masing pengguna
        if (isset($notifiable->no_hp) && $notifiable->no_hp) {
            app(WhatsAppService::class)->send($notifiable->no_hp, $this->judul, $this->pesan);
        }

        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'kategori' => $this->kategori,
            'url' => self::normalizeUrl($this->url),
            'wa_sent' => ! empty($notifiable->no_hp),
        ];
    }

    /**
     * Ubah URL internal absolut (mis. http://lifeup-fitness.test/trainer/pengajuan)
     * menjadi path relatif (/trainer/pengajuan) agar klik notifikasi tetap berjalan
     * baik dari laptop (Laragon .test) maupun dari HP via IP lokal.
     */
    public static function normalizeUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $url;
        }

        $host = strtolower($parts['host']);
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        $isInternal = $host === $appHost
            || in_array($host, ['localhost', '127.0.0.1', 'lifeup-fitness.test'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
            || filter_var($host, FILTER_VALIDATE_IP) !== false;

        if (! $isInternal) {
            return $url;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        return $path.$query.$fragment;
    }

    /**
     * Pastikan setiap notifikasi selalu punya URL tujuan yang valid & relatif
     * sesuai peran pengguna (termasuk untuk notifikasi lama yang url-nya null).
     */
    public static function resolveUrlForUser(object $user, ?string $url, string $kategori = 'umum'): string
    {
        $normalized = self::normalizeUrl($url);
        if (! empty($normalized)) {
            return $normalized;
        }

        $role = $user->role ?? 'member';

        return match ($kategori) {
            'pengumuman' => match ($role) {
                'admin' => '/admin/pengumuman',
                'trainer' => '/trainer/pemberitahuan',
                default => '/member/pemberitahuan',
            },
            'sesi_trainer' => match ($role) {
                'trainer' => '/trainer/pengajuan',
                'member' => '/member/trainer',
                default => '/admin/dashboard',
            },
            'masa_aktif', 'pembayaran' => match ($role) {
                'member' => '/member/paket',
                'admin' => '/admin/member',
                default => '/trainer/dashboard',
            },
            'member_hampir_habis' => '/admin/member?tab=hampir_habis',
            'member_expired' => '/admin/member?tab=expired',
            'member_aktif_kembali' => '/admin/member',
            'kelas' => match ($role) {
                'member' => '/member/jadwal',
                'trainer' => '/trainer/jadwal',
                default => '/admin/jadwal',
            },
            'aspirasi' => match ($role) {
                'admin' => '/admin/aspirasi',
                'trainer' => '/trainer/aspirasi',
                default => '/member/aspirasi',
            },
            default => match ($role) {
                'admin' => '/admin/dashboard',
                'trainer' => '/trainer/pemberitahuan',
                default => '/member/pemberitahuan',
            },
        };
    }
}
