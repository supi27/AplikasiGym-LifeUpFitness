<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public static function chatUrl(?string $phone, ?string $text = null): ?string
    {
        $normalized = self::normalizePhone($phone);
        if (! $normalized) {
            return null;
        }

        $url = "https://wa.me/{$normalized}";
        if ($text) {
            $url .= '?text='.rawurlencode($text);
        }

        return $url;
    }

    /**
     * Kirim pesan WhatsApp melalui Gateway (misal Fonnte) jika dikonfigurasi,
     * atau catat ke log whatsapp di lingkungan lokal tanpa mengganggu alur utama.
     */
    public function send(?string $phone, string $title, string $message): bool
    {
        $target = self::normalizePhone($phone);
        if (! $target) {
            return false;
        }

        $fullMessage = "*[Lifeup Fitness]*\n*{$title}*\n\n{$message}";
        $gatewayUrl = (string) env('WA_GATEWAY_URL', '');
        $gatewayToken = (string) env('WA_GATEWAY_TOKEN', '');

        if ($gatewayUrl !== '' && $gatewayToken !== '' && ! app()->runningUnitTests()) {
            try {
                $response = Http::timeout(5)
                    ->withHeaders(['Authorization' => $gatewayToken])
                    ->post($gatewayUrl, [
                        'target' => $target,
                        'message' => $fullMessage,
                    ]);

                if ($response->successful()) {
                    return true;
                }

                Log::warning('WA Gateway non-2xx response', [
                    'target' => $target,
                    'status' => $response->status(),
                ]);
            } catch (Throwable $e) {
                Log::warning('WA Gateway error: '.$e->getMessage(), ['target' => $target]);
            }
        }

        Log::info('WhatsApp notification dispatched', [
            'target' => $target,
            'wa_link' => self::chatUrl($target, $fullMessage),
            'title' => $title,
            'message' => $message,
        ]);

        return true;
    }
}
