<?php

namespace App\Console\Commands;

use App\Models\PendaftaranTertunda;
use App\Models\Transaksi;
use Illuminate\Console\Command;

class BersihkanPendaftaranTertunda extends Command
{
    protected $signature = 'pendaftaran:bersihkan';

    protected $description = 'Tandai gagal/kedaluwarsa pembayaran QRIS (> 30 menit) dan bersihkan pendaftaran tertunda';

    public function handle(): int
    {
        $expiredReg = PendaftaranTertunda::where('status', 'menunggu')
            ->where('expires_at', '<', now())
            ->update(['status' => 'kedaluwarsa']);

        $oldFinished = PendaftaranTertunda::whereIn('status', ['gagal', 'kedaluwarsa'])
            ->where('updated_at', '<', now()->subHours(2))
            ->delete();

        // Tandai transaksi QRIS pending yang lewat batas waktu 30 menit menjadi otomatis gagal
        $expiredTrx = Transaksi::with('pengajuan')
            ->where('status', 'pending')
            ->whereNotNull('kedaluwarsa_pada')
            ->where('kedaluwarsa_pada', '<', now())
            ->get();

        foreach ($expiredTrx as $trx) {
            $trx->update(['status' => 'gagal']);
            if ($trx->jenis === 'sesi_trainer' && $trx->pengajuan && $trx->pengajuan->status === 'pending') {
                $trx->pengajuan->update(['status' => 'gagal']);
            }
        }

        $this->info("Dibersihkan: {$expiredReg} pendaftaran kedaluwarsa, {$expiredTrx->count()} transaksi QRIS gagal, {$oldFinished} riwayat lama dihapus.");

        return self::SUCCESS;
    }
}
