<?php

namespace App\Console\Commands;

use App\Models\Pengumuman;
use Illuminate\Console\Command;

class ArsipkanPengumuman extends Command
{
    protected $signature = 'pengumuman:arsipkan';

    protected $description = 'Arsipkan pengumuman kedaluwarsa, bersihkan arsip tahunan (H+2 tahun baru), dan hapus riwayat notifikasi > 30 hari';

    public function handle(): int
    {
        $res = Pengumuman::jalankanPembersihanOtomatis();

        $this->info("{$res['diarsipkan']} pengumuman diarsipkan, {$res['arsip_dihapus']} arsip tahun lalu dibersihkan, {$res['notif_dihapus']} riwayat notifikasi (>30 hari) dihapus.");

        return self::SUCCESS;
    }
}
