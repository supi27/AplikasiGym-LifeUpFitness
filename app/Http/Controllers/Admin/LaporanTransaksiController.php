<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PesertaKelas;
use App\Models\TentangKami;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanTransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $periode = in_array($request->query('periode'), ['harian', 'rentang', 'bulanan', 'tahunan'], true)
            ? (string) $request->query('periode')
            : 'bulanan';
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $tanggal = (string) $request->query('tanggal', now()->toDateString());
        $tanggalDari = (string) $request->query('tanggal_dari', now()->startOfMonth()->toDateString());
        $tanggalSampai = (string) $request->query('tanggal_sampai', now()->toDateString());
        $jenis = (string) $request->query('jenis', 'semua');
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $transaksi = $this->filteredQuery($periode, $bulan, $tahun, $jenis, $tanggal, $tanggalDari, $tanggalSampai)
            ->orderBy('dibayar_pada', $dir)
            ->get();

        $totalPendapatan = (float) $transaksi->sum('nominal');

        return view('admin.laporan.index', compact(
            'transaksi',
            'totalPendapatan',
            'periode',
            'bulan',
            'tahun',
            'tanggal',
            'tanggalDari',
            'tanggalSampai',
            'jenis',
            'dir',
        ));
    }

    public function cetakPdf(Request $request): Response
    {
        $periode = in_array($request->query('periode'), ['harian', 'rentang', 'bulanan', 'tahunan'], true)
            ? (string) $request->query('periode')
            : 'bulanan';
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $tanggal = (string) $request->query('tanggal', now()->toDateString());
        $tanggalDari = (string) $request->query('tanggal_dari', now()->startOfMonth()->toDateString());
        $tanggalSampai = (string) $request->query('tanggal_sampai', now()->toDateString());
        $jenis = (string) $request->query('jenis', 'semua');
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $transaksi = $this->filteredQuery($periode, $bulan, $tahun, $jenis, $tanggal, $tanggalDari, $tanggalSampai)
            ->orderBy('dibayar_pada', $dir)
            ->get();

        $totalPendapatan = (float) $transaksi->sum('nominal');
        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.laporan-transaksi', compact(
            'transaksi',
            'totalPendapatan',
            'periode',
            'bulan',
            'tahun',
            'tanggal',
            'tanggalDari',
            'tanggalSampai',
            'jenis',
            'tentangKami',
        ))->setPaper('a4', 'landscape');

        return $pdf->stream("Laporan-Transaksi-Lifeup-{$periode}-{$tahun}.pdf");
    }

    public function destroy(Transaksi $transaksi): RedirectResponse
    {
        $kode = $transaksi->kode_transaksi;

        // Jika transaksi kelas berbayar dihapus, hapus juga pendaftaran peserta terkait transaksi tersebut
        PesertaKelas::where('transaksi_id', $transaksi->id)->delete();

        $transaksi->delete();

        return back()->with('success', "Transaksi {$kode} berhasil dihapus dari laporan.");
    }

    private function filteredQuery(
        string $periode,
        int $bulan,
        int $tahun,
        string $jenis,
        string $tanggal,
        string $tanggalDari,
        string $tanggalSampai
    ): Builder {
        return Transaksi::with(['member', 'paket', 'pengajuan.trainer', 'jadwal'])
            ->where('status', 'berhasil')
            ->when($periode === 'harian' && $tanggal !== '', fn ($q) => $q->whereDate('dibayar_pada', $tanggal))
            ->when($periode === 'rentang' && $tanggalDari !== '' && $tanggalSampai !== '', fn ($q) => $q->whereDate('dibayar_pada', '>=', $tanggalDari)->whereDate('dibayar_pada', '<=', $tanggalSampai))
            ->when($periode === 'bulanan', fn ($q) => $q->whereMonth('dibayar_pada', $bulan)->whereYear('dibayar_pada', $tahun))
            ->when($periode === 'tahunan', fn ($q) => $q->whereYear('dibayar_pada', $tahun))
            ->when($jenis !== 'semua', fn ($q) => $q->where('jenis', $jenis));
    }
}
