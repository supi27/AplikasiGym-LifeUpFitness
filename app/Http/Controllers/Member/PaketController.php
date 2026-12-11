<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\Transaksi;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService,
    ) {}

    public function index(Request $request): View
    {
        $member = $request->user()->load('paket.jadwalKelas');
        $pakets = Paket::with(['jadwalKelas' => function ($query) {
            $query->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
                ->orderBy('jam_mulai');
        }])->where('aktif', true)->orderBy('harga')->get();

        return view('member.paket.index', compact('member', 'pakets'));
    }

    public function beli(Request $request, Paket $paket): JsonResponse
    {
        abort_unless($paket->aktif, 404);

        $member = $request->user();
        $transaksi = $this->pembayaranService->buatTagihanPerpanjangan($member, $paket);

        return response()->json([
            'ok' => true,
            'order_id' => $transaksi->order_id,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'label' => "Perpanjangan: {$paket->nama_paket} ({$paket->durasi_hari} hari)",
            'nominal' => (float) $transaksi->nominal,
            'nominal_formatted' => 'Rp '.number_format((float) $transaksi->nominal, 0, ',', '.'),
            'qr_payload' => $transaksi->qr_payload,
            'expires_at' => $transaksi->kedaluwarsa_pada->toIso8601String(),
            'status_url' => route('member.transaksi.status', ['orderId' => $transaksi->order_id]),
            'cancel_url' => route('member.transaksi.batalkan', ['orderId' => $transaksi->order_id]),
            'simulate_url' => route('webhook.payment.simulate'),
        ]);
    }

    public function batalkanTransaksi(Request $request, string $orderId): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $member = $request->user();

        $transaksi = Transaksi::where('order_id', $orderId)
            ->where('member_id', $member->id)
            ->firstOrFail();

        if ($transaksi->status === 'pending') {
            $this->pembayaranService->prosesWebhook(
                $transaksi->order_id,
                'failed',
                number_format((float) $transaksi->nominal, 2, '.', '')
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => 'gagal',
                'message' => 'Transaksi dibatalkan dan status otomatis menjadi gagal.',
            ]);
        }

        return back()->with('success', 'Transaksi pending berhasil dibatalkan (status: Gagal).');
    }

    public function cekStatus(Request $request, string $orderId): JsonResponse
    {
        $member = $request->user();

        $transaksi = Transaksi::where('order_id', $orderId)
            ->where('member_id', $member->id)
            ->firstOrFail();

        if ($transaksi->status === 'pending' && $transaksi->kedaluwarsa_pada && $transaksi->kedaluwarsa_pada->isPast()) {
            $this->pembayaranService->prosesWebhook(
                $transaksi->order_id,
                'expired',
                number_format((float) $transaksi->nominal, 2, '.', '')
            );
            $transaksi->refresh();
        }

        return response()->json([
            'status' => $transaksi->status,
            'jenis' => $transaksi->jenis,
            'sisa_hari' => $member->fresh()->sisa_hari,
            'tanggal_berakhir' => $member->fresh()->tanggal_berakhir?->translatedFormat('d M Y'),
        ]);
    }
}
