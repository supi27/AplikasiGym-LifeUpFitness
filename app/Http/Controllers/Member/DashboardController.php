<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\JadwalKelas;
use App\Models\PengajuanSesi;
use App\Models\Pengumuman;
use App\Models\TentangKami;
use App\Models\Transaksi;
use App\Services\MasaAktifService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MasaAktifService $masaAktifService,
    ) {}

    public function index(Request $request): View
    {
        $member = $request->user()->load('paket');
        $this->masaAktifService->periksaMemberTunggal($member);
        $member->refresh();

        $pengumumanAktif = Pengumuman::where('status', 'aktif')
            ->whereDate('tanggal_berakhir', '>=', Carbon::today())
            ->latest()
            ->take(4)
            ->get();

        $jadwalKelas = JadwalKelas::with('trainer')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->take(5)
            ->get();

        $pengajuanTerbaru = PengajuanSesi::with('trainer')
            ->where('member_id', $member->id)
            ->latest()
            ->take(4)
            ->get();

        $riwayatTerbaru = Transaksi::with(['paket', 'pengajuan.trainer', 'jadwal'])
            ->where('member_id', $member->id)
            ->latest()
            ->take(4)
            ->get();

        return view('member.dashboard', compact(
            'member',
            'pengumumanAktif',
            'jadwalKelas',
            'pengajuanTerbaru',
            'riwayatTerbaru',
        ));
    }

    public function kartuMember(Request $request): Response
    {
        $member = $request->user()->load('paket');
        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.kartu-member', compact('member', 'tentangKami'))
            ->setPaper([0, 0, 225, 360], 'landscape');

        return $pdf->stream("Kartu-Member-{$member->username}.pdf");
    }
}
