<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Paket;
use App\Models\PendaftaranTertunda;
use App\Models\TentangKami;
use App\Models\Transaksi;
use App\Services\PembayaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RegistrasiController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:100'],
            'no_hp' => ['required', 'string', 'min:9', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', 'unique:members,email'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'paket_id' => ['required', 'exists:paket,id'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 karakter.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'no_hp.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'no_hp.min' => 'Nomor HP/WhatsApp minimal 9 digit (contoh: 081234567890).',
            'no_hp.max' => 'Nomor HP/WhatsApp maksimal 20 karakter.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 120 karakter.',
            'email.unique' => 'Email ini sudah terdaftar pada akun member lain.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'paket_id.required' => 'Paket member wajib dipilih.',
            'paket_id.exists' => 'Paket member yang dipilih tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 100 karakter.',
        ]);

        $paket = Paket::where('id', $validated['paket_id'])
            ->where('aktif', true)
            ->firstOrFail();

        $pending = $this->pembayaranService->buatPendaftaranTertunda($validated, $paket);

        return response()->json([
            'ok' => true,
            'order_id' => $pending->order_id,
            'session_token' => $pending->session_token,
            'paket_nama' => $paket->nama_paket,
            'durasi_hari' => $paket->durasi_hari,
            'nominal' => (float) $pending->nominal,
            'nominal_formatted' => 'Rp '.number_format((float) $pending->nominal, 0, ',', '.'),
            'qr_payload' => $pending->qr_payload,
            'expires_at' => $pending->expires_at->toIso8601String(),
            'status_url' => route('registrasi.status', ['orderId' => $pending->order_id]),
            'simulate_url' => route('webhook.payment.simulate'),
        ]);
    }

    public function status(Request $request, string $orderId): JsonResponse
    {
        $token = (string) $request->query('token', $request->header('X-Registration-Token', ''));

        $pending = PendaftaranTertunda::where('order_id', $orderId)
            ->where('session_token', $token)
            ->first();

        if (! $pending) {
            return response()->json(['status' => 'not_found'], 404);
        }

        if ($pending->status === 'menunggu' && $pending->expires_at->isPast()) {
            $pending->update(['status' => 'kedaluwarsa']);
        }

        $response = [
            'status' => $pending->status,
            'expires_at' => $pending->expires_at->toIso8601String(),
        ];

        if ($pending->status === 'berhasil' && $pending->created_username) {
            $transaksi = Transaksi::with('paket')
                ->where('order_id', $pending->order_id)
                ->first();

            $response['username'] = $pending->created_username;
            $response['nama_lengkap'] = $pending->nama_lengkap;
            $response['kode_transaksi'] = $transaksi?->kode_transaksi ?? $pending->order_id;
            $response['paket_nama'] = $transaksi?->paket?->nama_paket ?? '-';
            $response['nominal_formatted'] = 'Rp '.number_format((float) ($transaksi?->nominal ?? $pending->nominal), 0, ',', '.');
            $response['metode'] = strtoupper((string) ($transaksi?->metode ?? 'QRIS'));
            $response['dibayar_pada'] = ($transaksi?->dibayar_pada ?? $pending->updated_at)?->translatedFormat('d M Y, H:i').' WITA';
            $response['kartu_url'] = route('registrasi.kartu', [
                'orderId' => $pending->order_id,
                'token' => $pending->session_token,
            ]);
            $response['struk_url'] = route('registrasi.struk', [
                'orderId' => $pending->order_id,
                'token' => $pending->session_token,
            ]);
            $response['login_url'] = route('home', ['modal' => 'login', 'username' => $pending->created_username]);
        }

        return response()->json($response);
    }

    public function kartuMember(Request $request, string $orderId): Response
    {
        $token = (string) $request->query('token', '');

        $pending = PendaftaranTertunda::where('order_id', $orderId)
            ->where('session_token', $token)
            ->where('status', 'berhasil')
            ->firstOrFail();

        $member = Member::with('paket')->findOrFail($pending->created_member_id);
        $tentangKami = TentangKami::first();
        $loyalty = $member->loyaltyProgress();

        $pdf = Pdf::loadView('pdf.kartu-member', compact('member', 'tentangKami', 'loyalty'))
            ->setPaper([0, 0, 225, 360], 'landscape');

        return $pdf->stream("Kartu-Member-{$member->username}.pdf");
    }

    public function strukPembayaran(Request $request, string $orderId): Response
    {
        $token = (string) $request->query('token', '');

        $pending = PendaftaranTertunda::where('order_id', $orderId)
            ->where('session_token', $token)
            ->where('status', 'berhasil')
            ->firstOrFail();

        $transaksi = Transaksi::with(['member.paket', 'paket', 'pengajuan.trainer', 'jadwal'])
            ->where('order_id', $pending->order_id)
            ->firstOrFail();

        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.struk-pembayaran', compact('transaksi', 'tentangKami'))
            ->setPaper('a5', 'portrait');

        return $pdf->stream("Struk-Pembayaran-{$transaksi->kode_transaksi}.pdf");
    }
}
