<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatTrainerPesan extends Model
{
    protected $table = 'chat_trainer_pesan';

    protected $fillable = [
        'member_id',
        'trainer_id',
        'pengirim_role',
        'pengirim_id',
        'pesan',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id')->withTrashed();
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'trainer_id')->withTrashed();
    }

    /**
     * Hapus otomatis riwayat chat konsultasi privat (Member <-> Trainer)
     * yang sesinya sudah selesai lebih dari 3 bulan (90 hari).
     * Percakapan dengan sesi yang masih aktif (status = sukses) tetap aman.
     */
    public static function jalankanPembersihanOtomatis(): int
    {
        $batas = Carbon::now()->subDays(90);

        $pasangan = self::query()
            ->select('member_id', 'trainer_id')
            ->where('created_at', '<', $batas)
            ->distinct()
            ->get();

        $totalDihapus = 0;

        foreach ($pasangan as $pair) {
            $masihAktif = PengajuanSesi::where('member_id', $pair->member_id)
                ->where('trainer_id', $pair->trainer_id)
                ->where('status', 'sukses')
                ->exists();

            if ($masihAktif) {
                continue;
            }

            $sesiTerakhirSelesai = PengajuanSesi::where('member_id', $pair->member_id)
                ->where('trainer_id', $pair->trainer_id)
                ->where('status', 'selesai')
                ->orderByDesc('sesi_selesai_pada')
                ->orderByDesc('updated_at')
                ->first();

            $waktuSelesai = $sesiTerakhirSelesai?->sesi_selesai_pada ?? $sesiTerakhirSelesai?->updated_at;

            if ($waktuSelesai && $waktuSelesai->greaterThanOrEqualTo($batas)) {
                continue;
            }

            $totalDihapus += self::where('member_id', $pair->member_id)
                ->where('trainer_id', $pair->trainer_id)
                ->where('created_at', '<', $batas)
                ->delete();
        }

        return $totalDihapus;
    }
}
