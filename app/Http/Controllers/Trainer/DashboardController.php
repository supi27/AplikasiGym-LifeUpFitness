<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\JadwalKelas;
use App\Models\Member;
use App\Models\PengajuanSesi;
use App\Models\Pengumuman;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $trainer = $request->user();

        $pengajuanMenunggu = PengajuanSesi::where('trainer_id', $trainer->id)
            ->where('status', 'menunggu_konfirmasi')
            ->count();

        $sesiSukses = PengajuanSesi::where('trainer_id', $trainer->id)
            ->where('status', 'sukses')
            ->count();

        $jadwalMengajar = JadwalKelas::where('trainer_id', $trainer->id)
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->get();

        $totalMember = Member::count();

        $pengajuanTerbaru = PengajuanSesi::with('member')
            ->where('trainer_id', $trainer->id)
            ->latest()
            ->take(5)
            ->get();

        $pengumumanAktif = Pengumuman::where('status', 'aktif')
            ->whereDate('tanggal_berakhir', '>=', Carbon::today())
            ->latest()
            ->take(4)
            ->get();

        return view('trainer.dashboard', compact(
            'trainer',
            'pengajuanMenunggu',
            'sesiSukses',
            'jadwalMengajar',
            'totalMember',
            'pengajuanTerbaru',
            'pengumumanAktif',
        ));
    }
}
