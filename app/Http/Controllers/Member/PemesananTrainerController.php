<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\PengajuanSesi;
use App\Models\TentangKami;
use App\Models\Trainer;
use App\Notifications\GymNotification;
use App\Services\PembayaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PemesananTrainerController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService,
    ) {}

    public function index(Request $request): View
    {
        $member = $request->user();
        $trainers = Trainer::orderBy('nama_lengkap')->get();

        $pengajuans = PengajuanSesi::with('trainer')
            ->where('member_id', $member->id)
            ->latest()
            ->get();

        return view('member.trainer.index', compact('member', 'trainers', 'pengajuans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $member = $request->user();

        $validated = $request->validate([
            'trainer_id' => ['required', 'exists:trainers,id'],
            'tanggal_sesi' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jumlah_sesi' => ['nullable', 'integer', 'min:1', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $trainer = Trainer::findOrFail($validated['trainer_id']);
        $jumlahSesi = (int) ($validated['jumlah_sesi'] ?? 1);
        $totalHarga = (float) $trainer->tarif_sesi * $jumlahSesi;

        $pengajuan = PengajuanSesi::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'tanggal_sesi' => $validated['tanggal_sesi'],
            'jam_mulai' => $validated['jam_mulai'],
            'jumlah_sesi' => $jumlahSesi,
            'catatan' => $validated['catatan'] ?? null,
            'harga' => $totalHarga,
            'status' => 'menunggu_konfirmasi',
        ]);

        $trainer->notify(new GymNotification(
            judul: 'Pengajuan Sesi Baru dari Member',
            pesan: "{$member->nama_lengkap} ({$member->username}) mengajukan {$jumlahSesi} sesi mulai {$pengajuan->tanggal_sesi->translatedFormat('d M Y')} jam ".substr($pengajuan->jam_mulai, 0, 5).' (Total Rp '.number_format($totalHarga, 0, ',', '.').').',
            kategori: 'sesi_trainer',
            url: route('trainer.pengajuan.index'),
        ));

        return back()->with('success', "Pengajuan {$jumlahSesi} sesi trainer (Rp ".number_format($totalHarga, 0, ',', '.').') berhasil dikirim! Menunggu konfirmasi dari trainer.');
    }

    public function bayar(Request $request, PengajuanSesi $pengajuan): JsonResponse
    {
        abort_unless($pengajuan->member_id === $request->user()->id, 403);

        if (! in_array($pengajuan->status, ['menunggu_pembayaran', 'pending'], true)) {
            return response()->json(['ok' => false, 'message' => 'Pengajuan belum dikonfirmasi atau sudah selesai.'], 422);
        }

        if ($pengajuan->status === 'pending') {
            $pengajuan->update(['status' => 'menunggu_pembayaran']);
        }

        $transaksi = $this->pembayaranService->buatTagihanSesiTrainer($pengajuan);

        return response()->json([
            'ok' => true,
            'order_id' => $transaksi->order_id,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'label' => "Sesi Trainer: {$pengajuan->trainer->nama_lengkap} ({$pengajuan->jumlah_sesi} Sesi)",
            'nominal' => (float) $transaksi->nominal,
            'nominal_formatted' => 'Rp '.number_format((float) $transaksi->nominal, 0, ',', '.'),
            'qr_payload' => $transaksi->qr_payload,
            'expires_at' => $transaksi->kedaluwarsa_pada->toIso8601String(),
            'status_url' => route('member.transaksi.status', ['orderId' => $transaksi->order_id]),
            'cancel_url' => route('member.transaksi.batalkan', ['orderId' => $transaksi->order_id]),
            'simulate_url' => route('webhook.payment.simulate'),
        ]);
    }

    public function batalkan(Request $request, PengajuanSesi $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->member_id === $request->user()->id, 403);

        if (! in_array($pengajuan->status, ['menunggu_konfirmasi', 'menunggu_pembayaran', 'pending'], true)) {
            return back()->withErrors(['pengajuan' => 'Pengajuan tidak dapat dibatalkan.']);
        }

        $pengajuan->transaksi()
            ->where('status', 'pending')
            ->update(['status' => 'gagal']);

        $pengajuan->update(['status' => 'dibatalkan']);

        return back()->with('success', 'Pengajuan sesi trainer berhasil dibatalkan.');
    }

    public function cetakPdf(Request $request): Response
    {
        $member = $request->user();
        $pengajuans = PengajuanSesi::with(['member', 'trainer'])
            ->where('member_id', $member->id)
            ->latest()
            ->get();
        $tentangKami = TentangKami::first();
        $judulLaporan = "Riwayat Pengajuan Sesi — {$member->nama_lengkap} ({$member->username})";

        $pdf = Pdf::loadView('pdf.riwayat-pengajuan', compact('pengajuans', 'tentangKami', 'judulLaporan'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream("Riwayat-Pengajuan-{$member->username}.pdf");
    }
}
