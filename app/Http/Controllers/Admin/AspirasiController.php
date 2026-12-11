<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aspirasi;
use App\Models\Member;
use App\Models\TentangKami;
use App\Models\Trainer;
use App\Notifications\GymNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AspirasiController extends Controller
{
    public function index(Request $request): View
    {
        Aspirasi::jalankanPembersihanOtomatis();

        [$aspirasis, $filters] = $this->queryTerfilter($request);

        $daftarTahun = Aspirasi::selectRaw('DISTINCT YEAR(created_at) as tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values();

        if (! $daftarTahun->contains((int) now()->year)) {
            $daftarTahun->prepend((int) now()->year);
        }

        return view('admin.aspirasi.index', [
            'aspirasis' => $aspirasis,
            'kategori' => $filters['kategori'],
            'status' => $filters['status'],
            'bulan' => $filters['bulan'],
            'tahun' => $filters['tahun'],
            'tanggal' => $filters['tanggal'],
            'daftarTahun' => $daftarTahun,
        ]);
    }

    public function tanggapi(Request $request, Aspirasi $aspirasi): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:baru,dibaca,ditindaklanjuti'],
            'tanggapan_admin' => ['nullable', 'string'],
        ]);

        $aspirasi->update([
            'status' => $validated['status'],
            'tanggapan_admin' => $validated['tanggapan_admin'] ?? $aspirasi->tanggapan_admin,
            'ditanggapi_pada' => now(),
        ]);

        // Kirim notifikasi balasan ke pengirim (tetap bisa diterima di akunnya tanpa membuka anonimitas di UI admin)
        $pengirim = $aspirasi->pengirim_role === 'trainer'
            ? Trainer::find($aspirasi->pengirim_id)
            : Member::find($aspirasi->pengirim_id);

        if ($pengirim && ! empty($validated['tanggapan_admin'])) {
            $pengirim->notify(new GymNotification(
                judul: "Tanggapan Admin atas {$aspirasi->kategori_label}: {$aspirasi->subjek}",
                pesan: str($validated['tanggapan_admin'])->limit(140)->toString(),
                kategori: 'aspirasi',
                url: route($aspirasi->pengirim_role.'.aspirasi.index'),
            ));
        }

        return back()->with('success', 'Status & tanggapan berhasil disimpan.');
    }

    public function destroy(Aspirasi $aspirasi): RedirectResponse
    {
        $aspirasi->delete();

        return back()->with('success', 'Data kritik/saran/pengaduan berhasil dihapus.');
    }

    public function cetakPdf(Request $request): Response
    {
        Aspirasi::jalankanPembersihanOtomatis();

        [$aspirasis, $filters] = $this->queryTerfilter($request);
        $tentangKami = TentangKami::first();

        $periodeLabel = 'Semua Periode';
        if ($filters['tanggal']) {
            $periodeLabel = 'Tanggal '.Carbon::parse($filters['tanggal'])->translatedFormat('d F Y');
        } elseif ($filters['bulan'] && $filters['tahun']) {
            $periodeLabel = Carbon::createFromDate((int) $filters['tahun'], (int) $filters['bulan'], 1)->translatedFormat('F Y');
        } elseif ($filters['bulan']) {
            $periodeLabel = 'Bulan '.Carbon::createFromDate(now()->year, (int) $filters['bulan'], 1)->translatedFormat('F');
        } elseif ($filters['tahun']) {
            $periodeLabel = 'Tahun '.$filters['tahun'];
        }

        $pdf = Pdf::loadView('pdf.laporan-aspirasi', [
            'aspirasis' => $aspirasis,
            'tentangKami' => $tentangKami,
            'kategori' => $filters['kategori'],
            'status' => $filters['status'],
            'periodeLabel' => $periodeLabel,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('Laporan-Kritik-Saran-Pengaduan-Lifeup.pdf');
    }

    /**
     * @return array{0: \Illuminate\Database\Eloquent\Collection, 1: array{kategori: string, status: string, bulan: string, tahun: string, tanggal: string}}
     */
    private function queryTerfilter(Request $request): array
    {
        $kategori = (string) $request->query('kategori', 'semua');
        $status = (string) $request->query('status', 'semua');
        $bulan = trim((string) $request->query('bulan', ''));
        $tahun = trim((string) $request->query('tahun', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));

        $aspirasis = Aspirasi::query()
            ->when($kategori !== 'semua', fn ($q) => $q->where('kategori', $kategori))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($tanggal !== '', fn ($q) => $q->whereDate('created_at', $tanggal))
            ->when($tanggal === '' && $tahun !== '' && ctype_digit($tahun), fn ($q) => $q->whereYear('created_at', (int) $tahun))
            ->when($tanggal === '' && $bulan !== '' && ctype_digit($bulan), fn ($q) => $q->whereMonth('created_at', (int) $bulan))
            ->latest()
            ->get();

        return [$aspirasis, compact('kategori', 'status', 'bulan', 'tahun', 'tanggal')];
    }
}
