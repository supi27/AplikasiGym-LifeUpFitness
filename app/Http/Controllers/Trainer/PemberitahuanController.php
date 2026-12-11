<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PemberitahuanController extends Controller
{
    public function index(Request $request): View
    {
        Pengumuman::jalankanPembersihanOtomatis();

        $user = $request->user();

        // Hapus otomatis riwayat notifikasi yang sudah dibaca lebih dari 30 hari
        $user->readNotifications()
            ->where('read_at', '<', Carbon::now()->subDays(30))
            ->delete();

        $pengumuman = Pengumuman::with('admin')
            ->where('status', 'aktif')
            ->latest()
            ->get();

        $riwayatPengumuman = Pengumuman::with('admin')
            ->where('status', 'arsip')
            ->orderByDesc('tanggal_berakhir')
            ->take(30)
            ->get();

        $notifikasiBaru = $user->unreadNotifications()->latest()->take(50)->get();
        $riwayatNotifikasi = $user->readNotifications()->latest('read_at')->take(100)->get();

        return view('shared.pemberitahuan', compact(
            'pengumuman',
            'riwayatPengumuman',
            'notifikasiBaru',
            'riwayatNotifikasi',
        ));
    }
}
