<?php

namespace App\Console\Commands;

use App\Services\MasaAktifService;
use Illuminate\Console\Command;

class CekMasaAktifMember extends Command
{
    protected $signature = 'member:cek-masa-aktif';

    protected $description = 'Periksa masa aktif member, ubah status kedaluwarsa, dan kirim pengingat H-3';

    public function handle(MasaAktifService $masaAktifService): int
    {
        $result = $masaAktifService->periksaSemuaMember();

        $this->info("Selesai: {$result['kedaluwarsa']} member kedaluwarsa, {$result['pengingat_h3']} pengingat H-3 dikirim.");

        return self::SUCCESS;
    }
}
