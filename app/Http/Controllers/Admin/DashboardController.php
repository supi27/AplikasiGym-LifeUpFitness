<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\PengajuanSesi;
use App\Models\Pengumuman;
use App\Models\Trainer;
use App\Models\Transaksi;
use App\Services\MasaAktifService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(MasaAktifService $masaAktifService): View
    {
        // Sinkronisasi cepat pengumuman expired & masa aktif member (notif H-3 & expired ke admin)
        Pengumuman::where('status', 'aktif')
            ->whereDate('tanggal_berakhir', '<', Carbon::today())
            ->update(['status' => 'arsip']);
        $masaAktifService->periksaSemuaMember();

        $memberAktif = Member::where('status', 'aktif')
            ->whereDate('tanggal_berakhir', '>=', Carbon::today())
            ->count();
        $totalTrainer = Trainer::count();
        $pendapatanBulanIni = (float) Transaksi::where('status', 'berhasil')
            ->whereMonth('dibayar_pada', now()->month)
            ->whereYear('dibayar_pada', now()->year)
            ->sum('nominal');
        $pengajuanMenunggu = PengajuanSesi::where('status', 'menunggu_konfirmasi')->count();
        $pengumumanAktif = Pengumuman::where('status', 'aktif')->count();

        // Grafik pendapatan 6 bulan terakhir
        $chartLabels = [];
        $chartValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $chartLabels[] = $date->translatedFormat('M Y');
            $chartValues[] = (float) Transaksi::where('status', 'berhasil')
                ->whereMonth('dibayar_pada', $date->month)
                ->whereYear('dibayar_pada', $date->year)
                ->sum('nominal');
        }

        $transaksiTerbaru = Transaksi::with(['member', 'paket'])
            ->latest()
            ->take(6)
            ->get();

        $pengajuanTerbaru = PengajuanSesi::with(['member', 'trainer'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'memberAktif',
            'totalTrainer',
            'pendapatanBulanIni',
            'pengajuanMenunggu',
            'pengumumanAktif',
            'chartLabels',
            'chartValues',
            'transaksiTerbaru',
            'pengajuanTerbaru',
        ));
    }
}
