<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\PengajuanSesi;
use App\Models\TentangKami;
use App\Notifications\GymNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(Request $request): View
    {
        $trainer = $request->user();

        $pengajuans = PengajuanSesi::with('member')
            ->where('trainer_id', $trainer->id)
            ->latest()
            ->get();

        return view('trainer.pengajuan.index', compact('pengajuans', 'trainer'));
    }

    public function konfirmasi(Request $request, PengajuanSesi $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->trainer_id === $request->user()->id, 403);

        if ($pengajuan->status !== 'menunggu_konfirmasi') {
            return back()->withErrors(['pengajuan' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $pengajuan->update([
            'status' => 'menunggu_pembayaran',
            'dikonfirmasi_pada' => now(),
        ]);

        if ($pengajuan->member) {
            $pengajuan->member->notify(new GymNotification(
                judul: 'Pengajuan Sesi Dikonfirmasi Trainer!',
                pesan: "Trainer {$request->user()->nama_lengkap} menyetujui sesi Anda pada {$pengajuan->tanggal_sesi->translatedFormat('d M Y')} jam ".substr($pengajuan->jam_mulai, 0, 5).'. Silakan lakukan pembayaran melalui QR di menu Pemesanan Trainer.',
                kategori: 'sesi_trainer',
                url: route('member.trainer.index'),
            ));
        }

        return back()->with('success', 'Pengajuan dikonfirmasi. Pemberitahuan pembayaran QR telah dikirim ke member.');
    }

    public function tolak(Request $request, PengajuanSesi $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->trainer_id === $request->user()->id, 403);

        if ($pengajuan->status !== 'menunggu_konfirmasi') {
            return back()->withErrors(['pengajuan' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'max:255'],
        ]);

        $pengajuan->update([
            'status' => 'ditolak',
            'alasan_penolakan' => $validated['alasan_penolakan'] ?? 'Jadwal trainer tidak tersedia.',
        ]);

        if ($pengajuan->member) {
            $pengajuan->member->notify(new GymNotification(
                judul: 'Pengajuan Sesi Ditolak',
                pesan: "Trainer {$request->user()->nama_lengkap} menolak pengajuan sesi Anda. Alasan: {$pengajuan->alasan_penolakan}",
                kategori: 'sesi_trainer',
                url: route('member.trainer.index'),
            ));
        }

        return back()->with('success', 'Pengajuan sesi telah ditolak.');
    }

    public function selesaikan(Request $request, PengajuanSesi $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->trainer_id === $request->user()->id, 403);

        if ($pengajuan->status !== 'sukses') {
            return back()->withErrors(['pengajuan' => 'Hanya sesi berstatus Sukses (Aktif) yang dapat diakhiri.']);
        }

        $pengajuan->update([
            'status' => 'selesai',
            'sesi_selesai_pada' => now(),
        ]);

        if ($pengajuan->member) {
            $pengajuan->member->notify(new GymNotification(
                judul: 'Sesi Personal Trainer Selesai!',
                pesan: "Trainer {$request->user()->nama_lengkap} telah mengakhiri paket {$pengajuan->jumlah_sesi} sesi PT Anda. Terima kasih telah berlatih bersama Lifeup Fitness!",
                kategori: 'sesi_trainer',
                url: route('member.trainer.index'),
            ));
        }

        return back()->with('success', "Seluruh {$pengajuan->jumlah_sesi} sesi PT bersama {$pengajuan->member?->nama_lengkap} telah ditandai selesai.");
    }

    public function cetakPdf(Request $request): Response
    {
        $trainer = $request->user();
        $pengajuans = PengajuanSesi::with(['member', 'trainer'])
            ->where('trainer_id', $trainer->id)
            ->latest()
            ->get();
        $tentangKami = TentangKami::first();
        $judulLaporan = "Riwayat Pengajuan Member — {$trainer->nama_lengkap} ({$trainer->username})";

        $pdf = Pdf::loadView('pdf.riwayat-pengajuan', compact('pengajuans', 'tentangKami', 'judulLaporan'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream("Riwayat-Pengajuan-Member-{$trainer->username}.pdf");
    }
}
