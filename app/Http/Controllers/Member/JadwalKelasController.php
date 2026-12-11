<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ForumKelasPesan;
use App\Models\JadwalKelas;
use App\Models\PesertaKelas;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalKelasController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService,
    ) {}

    public function index(Request $request): View
    {
        ForumKelasPesan::jalankanPembersihanOtomatis();

        $member = $request->user()->load('paket.jadwalKelas');

        $jadwals = JadwalKelas::with('trainer')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->get();

        $includedIds = $member->paket?->jadwalKelas->pluck('id')->all() ?? [];

        $jadwalMeta = [];
        foreach ($jadwals as $j) {
            $sesiTanggal = $j->sesiAktifTanggal();
            $jadwalMeta[$j->id] = [
                'tanggal_sesi' => $sesiTanggal,
                'peserta_aktif' => $j->pesertaSesiAktifCount(),
                'sudah_berakhir' => $j->sudahBerakhir(),
                'status' => $j->statusMember($member->id),
            ];
        }

        return view('member.jadwal.index', compact('jadwals', 'includedIds', 'member', 'jadwalMeta'));
    }

    public function daftar(Request $request, JadwalKelas $jadwal): JsonResponse|RedirectResponse
    {
        $member = $request->user()->load('paket.jadwalKelas');

        if ($jadwal->sudahBerakhir()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Sesi kelas khusus ini telah berakhir.'], 422);
            }

            return back()->withErrors(['kelas' => 'Sesi kelas khusus ini telah berakhir.']);
        }

        $tanggalSesi = $jadwal->sesiAktifTanggal()->toDateString();

        $sudahTerdaftar = PesertaKelas::where('member_id', $member->id)
            ->where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal_sesi', $tanggalSesi)
            ->exists();

        if ($sudahTerdaftar) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Anda sudah terdaftar pada sesi kelas ini.'], 422);
            }

            return back()->with('success', 'Anda sudah terdaftar pada sesi kelas ini.');
        }

        $jumlahPesertaSesi = PesertaKelas::where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal_sesi', $tanggalSesi)
            ->count();

        if ($jadwal->kapasitas && $jumlahPesertaSesi >= $jadwal->kapasitas) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Kuota kelas untuk sesi ini sudah penuh.'], 422);
            }

            return back()->withErrors(['kelas' => 'Kuota kelas untuk sesi ini sudah penuh.']);
        }

        $termasukPaket = $member->paket?->jadwalKelas->contains('id', $jadwal->id) ?? false;

        // Kelas gratis atau termasuk dalam paket member langsung terdaftar untuk sesi aktif
        if ((float) $jadwal->biaya <= 0 || $termasukPaket) {
            PesertaKelas::create([
                'member_id' => $member->id,
                'jadwal_id' => $jadwal->id,
                'tanggal_sesi' => $tanggalSesi,
            ]);

            $tglLabel = $jadwal->sesiAktifTanggal()->translatedFormat('d M Y');
            $pesan = $termasukPaket && (float) $jadwal->biaya > 0
                ? "Berhasil mendaftar di kelas {$jadwal->nama_kelas} ({$tglLabel}) — Gratis Termasuk Paket {$member->paket->nama_paket}!"
                : "Berhasil mendaftar di kelas {$jadwal->nama_kelas} ({$tglLabel})!";

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'free' => true, 'message' => $pesan]);
            }

            return back()->with('success', $pesan);
        }

        // Kelas berbayar -> QR Payment
        $transaksi = $this->pembayaranService->buatTagihanKelas($member, $jadwal);
        $tglLabel = $jadwal->sesiAktifTanggal()->translatedFormat('d M Y');

        return response()->json([
            'ok' => true,
            'free' => false,
            'order_id' => $transaksi->order_id,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'label' => "Kelas: {$jadwal->nama_kelas} ({$jadwal->hari}, {$tglLabel})",
            'nominal' => (float) $transaksi->nominal,
            'nominal_formatted' => 'Rp '.number_format((float) $transaksi->nominal, 0, ',', '.'),
            'qr_payload' => $transaksi->qr_payload,
            'expires_at' => $transaksi->kedaluwarsa_pada->toIso8601String(),
            'status_url' => route('member.transaksi.status', ['orderId' => $transaksi->order_id]),
            'cancel_url' => route('member.transaksi.batalkan', ['orderId' => $transaksi->order_id]),
            'simulate_url' => route('webhook.payment.simulate'),
        ]);
    }
}
