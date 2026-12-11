<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TentangKami extends Model
{
    protected $table = 'tentang_kami';

    protected $fillable = [
        'nama_gym',
        'deskripsi',
        'alamat',
        'kontak',
        'jam_operasional',
    ];

    protected function casts(): array
    {
        return [
            'jam_operasional' => 'array',
        ];
    }

    /**
     * Default HTML jam operasional sesuai jadwal resmi Lifeup Fitness.
     */
    public static function defaultJamOperasionalHtml(): string
    {
        return '<ul>'
            .'<li><strong>Senin - Rabu &amp; Sabtu:</strong> 07:30 - 22:00 WITA</li>'
            .'<li><strong>Jumat:</strong> 07:30 - 22:00 WITA (Istirahat 11:30 - 13:00 WITA)</li>'
            .'<li><strong>Kamis &amp; Minggu:</strong> 07:30 - 18:00 WITA</li>'
            .'</ul>';
    }

    /**
     * Konfigurasi jadwal harian JS (0=Minggu .. 6=Sabtu) + override status mendadak
     * agar status Gym Buka / Istirahat / Tutup selalu sinkron dengan Tentang Kami.
     */
    public static function operatingSchedule(?self $record = null): array
    {
        $days = [
            0 => ['open' => 7 * 60 + 30, 'close' => 18 * 60, 'break_start' => null, 'break_end' => null, 'label' => '07:30 - 18:00'], // Minggu
            1 => ['open' => 7 * 60 + 30, 'close' => 22 * 60, 'break_start' => null, 'break_end' => null, 'label' => '07:30 - 22:00'], // Senin
            2 => ['open' => 7 * 60 + 30, 'close' => 22 * 60, 'break_start' => null, 'break_end' => null, 'label' => '07:30 - 22:00'], // Selasa
            3 => ['open' => 7 * 60 + 30, 'close' => 22 * 60, 'break_start' => null, 'break_end' => null, 'label' => '07:30 - 22:00'], // Rabu
            4 => ['open' => 7 * 60 + 30, 'close' => 18 * 60, 'break_start' => null, 'break_end' => null, 'label' => '07:30 - 18:00'], // Kamis
            5 => ['open' => 7 * 60 + 30, 'close' => 22 * 60, 'break_start' => 11 * 60 + 30, 'break_end' => 13 * 60, 'label' => '07:30 - 22:00 (Istirahat 11:30 - 13:00)'], // Jumat
            6 => ['open' => 7 * 60 + 30, 'close' => 22 * 60, 'break_start' => null, 'break_end' => null, 'label' => '07:30 - 22:00'], // Sabtu
        ];

        $record ??= static::query()->first();
        $raw = $record?->jam_operasional;

        $override = 'otomatis';
        $overrideNote = '';
        if (is_array($raw)) {
            $ov = (string) ($raw['status_override'] ?? 'otomatis');
            if (in_array($ov, ['otomatis', 'buka', 'tutup'], true)) {
                $override = $ov;
            }
            $overrideNote = trim((string) ($raw['catatan_status'] ?? ''));
        }

        if (empty($raw)) {
            return [
                'override' => $override,
                'override_note' => $overrideNote,
                'days' => $days,
            ];
        }

        $lines = [];
        if (is_array($raw)) {
            if (isset($raw['html']) && is_string($raw['html'])) {
                $clean = preg_replace('/<\/(li|p|div|br)\s*>/i', "\n", $raw['html']);
                $clean = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES, 'UTF-8');
                $lines = preg_split('/\r?\n|•/', $clean) ?: [];
            } else {
                foreach ($raw as $hari => $jam) {
                    if (in_array((string) $hari, ['status_override', 'catatan_status'], true)) {
                        continue;
                    }
                    if (is_string($jam) && trim($jam) !== '') {
                        $lines[] = is_string($hari) ? "{$hari}: {$jam}" : $jam;
                    }
                }
            }
        } elseif (is_string($raw)) {
            $clean = preg_replace('/<\/(li|p|div|br)\s*>/i', "\n", $raw);
            $clean = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES, 'UTF-8');
            $lines = preg_split('/\r?\n|•/', $clean) ?: [];
        }

        $dayMap = [
            'minggu' => 0, 'ahad' => 0,
            'senin' => 1, 'selasa' => 2, 'rabu' => 3,
            'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6,
        ];

        foreach ($lines as $line) {
            $lineLower = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $line)));
            if ($lineLower === '') {
                continue;
            }

            $matchedDays = [];
            // 1. Parse rentang hari (misal: senin - rabu)
            if (preg_match_all('/(senin|selasa|rabu|kamis|jum\'?at|sabtu|minggu|ahad)\s*(?:-|–|—|s\/d|sd|sampai)\s*(senin|selasa|rabu|kamis|jum\'?at|sabtu|minggu|ahad)/u', $lineLower, $dmAll, PREG_SET_ORDER)) {
                foreach ($dmAll as $dm) {
                    $start = $dayMap[$dm[1]] ?? null;
                    $end = $dayMap[$dm[2]] ?? null;
                    if ($start !== null && $end !== null) {
                        $cur = $start;
                        for ($i = 0; $i < 7; $i++) {
                            $matchedDays[$cur] = $cur;
                            if ($cur === $end) {
                                break;
                            }
                            $cur = ($cur + 1) % 7;
                        }
                    }
                }
            }
            // 2. Parse juga hari tambahan di baris yang sama (misal: "Senin - Rabu & Sabtu" atau "Kamis & Minggu")
            foreach ($dayMap as $name => $num) {
                if (preg_match('/\b'.preg_quote($name, '/').'\b/u', $lineLower)) {
                    $matchedDays[$num] = $num;
                }
            }
            if (str_contains($lineLower, 'setiap hari')) {
                $matchedDays = [0 => 0, 1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 6];
            }

            if (empty($matchedDays)) {
                continue;
            }

            // Cek jika hari libur penuh (bukan "tutup sementara" / "istirahat")
            if ((str_contains($lineLower, 'libur') || str_contains($lineLower, 'tutup'))
                && ! str_contains($lineLower, 'istirahat')
                && ! str_contains($lineLower, 'sementara')
                && ! preg_match('/\d{1,2}[:.]\d{2}\s*(?:-|–|—|s\/d|sd|sampai)\s*\d{1,2}[:.]\d{2}/u', $lineLower)) {
                foreach ($matchedDays as $d) {
                    $days[$d] = null;
                }
                continue;
            }

            // Parse jam istirahat opsional (misal: "istirahat 11:30 - 13:00")
            $breakStart = null;
            $breakEnd = null;
            $breakLabel = '';
            $lineWithoutBreak = $lineLower;
            if (preg_match('/(?:istirahat|tutup sementara)[^0-9]*(\d{1,2})[:.](\d{2})\s*(?:-|–|—|s\/d|sd|sampai)\s*(\d{1,2})[:.](\d{2})/u', $lineLower, $bm)) {
                $breakStart = ((int) $bm[1]) * 60 + (int) $bm[2];
                $breakEnd = ((int) $bm[3]) * 60 + (int) $bm[4];
                $breakLabel = sprintf(' (Istirahat %02d:%02d - %02d:%02d)', (int) $bm[1], (int) $bm[2], (int) $bm[3], (int) $bm[4]);
                $lineWithoutBreak = str_replace($bm[0], '', $lineLower);
            }

            if (preg_match('/(\d{1,2})[:.](\d{2})\s*(?:-|–|—|s\/d|sd|sampai)\s*(\d{1,2})[:.](\d{2})/u', $lineWithoutBreak, $tm)) {
                $openMin = ((int) $tm[1]) * 60 + (int) $tm[2];
                $closeMin = ((int) $tm[3]) * 60 + (int) $tm[4];
                $label = sprintf('%02d:%02d - %02d:%02d', (int) $tm[1], (int) $tm[2], (int) $tm[3], (int) $tm[4]).$breakLabel;
                foreach ($matchedDays as $d) {
                    $days[$d] = [
                        'open' => $openMin,
                        'close' => $closeMin,
                        'break_start' => $breakStart,
                        'break_end' => $breakEnd,
                        'label' => $label,
                    ];
                }
            }
        }

        return [
            'override' => $override,
            'override_note' => $overrideNote,
            'days' => $days,
        ];
    }
}
