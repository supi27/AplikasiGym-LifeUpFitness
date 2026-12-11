<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TentangKami;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TentangKamiController extends Controller
{
    public function index(): View
    {
        $tentangKami = TentangKami::firstOrCreate(
            ['id' => 1],
            [
                'nama_gym' => 'Lifeup Fitness',
                'deskripsi' => 'Pusat kebugaran modern Lifeup Fitness.',
                'alamat' => 'Indonesia',
                'kontak' => '0812-3456-7890',
                'jam_operasional' => [
                    'html' => TentangKami::defaultJamOperasionalHtml(),
                    'status_override' => 'otomatis',
                    'catatan_status' => '',
                ],
            ]
        );

        $operasionalHtml = $this->resolveOperasionalHtml($tentangKami->jam_operasional);
        $statusOverride = (string) ($tentangKami->jam_operasional['status_override'] ?? 'otomatis');
        $catatanStatus = (string) ($tentangKami->jam_operasional['catatan_status'] ?? '');

        return view('admin.tentang-kami.index', compact('tentangKami', 'operasionalHtml', 'statusOverride', 'catatanStatus'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_gym' => ['required', 'string', 'max:100'],
            'deskripsi' => ['required', 'string'],
            'alamat' => ['required', 'string'],
            'kontak' => ['required', 'string', 'max:100'],
            'jam_operasional_html' => ['required', 'string'],
        ]);

        $tentangKami = TentangKami::firstOrFail();
        $existing = is_array($tentangKami->jam_operasional) ? $tentangKami->jam_operasional : [];

        $tentangKami->update([
            'nama_gym' => $validated['nama_gym'],
            'deskripsi' => HtmlSanitizer::clean($validated['deskripsi']),
            'alamat' => $validated['alamat'],
            'kontak' => $validated['kontak'],
            'jam_operasional' => [
                'html' => HtmlSanitizer::clean($validated['jam_operasional_html']),
                'status_override' => (string) ($existing['status_override'] ?? 'otomatis'),
                'catatan_status' => (string) ($existing['catatan_status'] ?? ''),
            ],
        ]);

        return back()->with('success', 'Informasi Tentang Kami & Waktu Operasional berhasil diperbarui.');
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status_override' => ['required', 'in:otomatis,buka,tutup'],
            'catatan_status' => ['nullable', 'string', 'max:120'],
        ]);

        $tentangKami = TentangKami::firstOrFail();
        $existingHtml = $this->resolveOperasionalHtml($tentangKami->jam_operasional);
        if ($existingHtml === '') {
            $existingHtml = TentangKami::defaultJamOperasionalHtml();
        }

        $tentangKami->update([
            'jam_operasional' => [
                'html' => $existingHtml,
                'status_override' => $validated['status_override'],
                'catatan_status' => $validated['status_override'] === 'otomatis'
                    ? ''
                    : trim((string) ($validated['catatan_status'] ?? '')),
            ],
        ]);

        $label = match ($validated['status_override']) {
            'tutup' => 'Gym berhasil disetel ke TUTUP MENDADAK.',
            'buka' => 'Gym berhasil disetel ke BUKA MENDADAK.',
            default => 'Status gym dikembalikan ke OTOMATIS (mengikuti jadwal operasional).',
        };

        return back()->with('success', $label);
    }

    private function resolveOperasionalHtml(?array $jamOperasional): string
    {
        if (! $jamOperasional) {
            return '';
        }

        if (isset($jamOperasional['html']) && is_string($jamOperasional['html'])) {
            return $jamOperasional['html'];
        }

        $items = [];
        foreach ($jamOperasional as $hari => $waktu) {
            $h = e((string) $hari);
            $w = e((string) $waktu);
            $items[] = "<li><strong>{$h}:</strong> {$w}</li>";
        }

        return '<ul>'.implode('', $items).'</ul>';
    }
}
