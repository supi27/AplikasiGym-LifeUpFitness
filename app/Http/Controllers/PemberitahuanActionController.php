<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use App\Models\TentangKami;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PemberitahuanActionController extends Controller
{
    public function cetakPdf(Request $request): Response
    {
        $user = $request->user();
        $notifikasi = $user->notifications()->latest()->get();
        $riwayatPengumuman = Pengumuman::where('status', 'arsip')
            ->orderByDesc('tanggal_berakhir')
            ->get();
        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.riwayat-pemberitahuan', compact(
            'user',
            'notifikasi',
            'riwayatPengumuman',
            'tentangKami',
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("Riwayat-Pemberitahuan-{$user->username}.pdf");
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notif = $request->user()->unreadNotifications()->where('id', $id)->first();
        if ($notif) {
            $notif->markAsRead();
        }

        return back()->with('success', 'Notifikasi ditandai dibaca dan dipindahkan ke Riwayat Notifikasi.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Seluruh notifikasi ditandai dibaca dan dipindahkan ke Riwayat Notifikasi.');
    }

    public function destroyNotifikasi(Request $request, string $id): RedirectResponse
    {
        $notif = $request->user()->notifications()->where('id', $id)->first();
        if ($notif) {
            $notif->delete();
        }

        return back()->with('success', 'Riwayat notifikasi berhasil dihapus.');
    }

    public function destroySemuaNotifikasi(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return back()->with('success', 'Seluruh riwayat notifikasi akun Anda berhasil dihapus.');
    }
}
