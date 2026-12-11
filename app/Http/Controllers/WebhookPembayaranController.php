<?php

namespace App\Http\Controllers;

use App\Models\PendaftaranTertunda;
use App\Models\Transaksi;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookPembayaranController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:64'],
            'status' => ['required', 'string', 'in:settlement,berhasil,paid,failed,gagal,expired'],
            'nominal' => ['required', 'numeric'],
            'gateway_ref' => ['nullable', 'string', 'max:100'],
        ]);

        $signature = (string) $request->header('X-Lifeup-Signature', '');
        $nominalStr = number_format((float) $validated['nominal'], 2, '.', '');

        if (! $this->pembayaranService->verifySignature($validated['order_id'], $validated['status'], $nominalStr, $signature)) {
            return response()->json(['ok' => false, 'message' => 'Signature tidak valid.'], 403);
        }

        $result = $this->pembayaranService->prosesWebhook(
            orderId: $validated['order_id'],
            statusGateway: $validated['status'],
            nominal: $nominalStr,
            gatewayRef: $validated['gateway_ref'] ?? null,
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /**
     * Simulator QRIS Sandbox untuk pengujian & demonstrasi alur pembayaran QR.
     */
    public function simulate(Request $request): JsonResponse
    {
        if (! config('services.payment.sandbox_mode', false)) {
            return response()->json([
                'ok' => false,
                'message' => 'Mode sandbox pembayaran dinonaktifkan.',
            ], 403);
        }

        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:64'],
            'status' => ['required', 'in:settlement,failed,expired'],
        ]);

        $orderId = $validated['order_id'];
        $nominal = null;

        if (str_starts_with($orderId, 'REG-')) {
            $pending = PendaftaranTertunda::where('order_id', $orderId)->first();
            $nominal = $pending?->nominal;
        } else {
            $trx = Transaksi::where('order_id', $orderId)->first();
            $nominal = $trx?->nominal;
        }

        if ($nominal === null) {
            return response()->json(['ok' => false, 'message' => 'Tagihan tidak ditemukan.'], 404);
        }

        $nominalStr = number_format((float) $nominal, 2, '.', '');

        $result = $this->pembayaranService->prosesWebhook(
            orderId: $orderId,
            statusGateway: $validated['status'],
            nominal: $nominalStr,
            gatewayRef: 'SANDBOX-'.strtoupper(substr(md5($orderId.microtime()), 0, 8)),
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
