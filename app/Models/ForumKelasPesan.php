<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumKelasPesan extends Model
{
    protected $table = 'forum_kelas_pesan';

    protected $fillable = [
        'jadwal_id',
        'tanggal_sesi',
        'pengirim_role',
        'pengirim_id',
        'nama_pengirim',
        'username_pengirim',
        'pesan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sesi' => 'date',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalKelas::class, 'jadwal_id');
    }

    /**
     * Hapus otomatis pesan Forum Diskusi Kelas setelah 48 jam sejak jam selesai sesi kelas berakhir.
     * (Setelah kelas selesai: 0–24 jam read-only bagi peserta sesi tersebut; > 48 jam terhapus otomatis.)
     */
    public static function jalankanPembersihanOtomatis(?Carbon $now = null): int
    {
        $now = $now ?? Carbon::now();

        $totalDihapus = self::whereNull('tanggal_sesi')
            ->where('created_at', '<', $now->copy()->subHours(48))
            ->delete();

        $grup = self::query()
            ->select('jadwal_id', 'tanggal_sesi')
            ->whereNotNull('tanggal_sesi')
            ->distinct()
            ->get();

        if ($grup->isEmpty()) {
            return $totalDihapus;
        }

        $jadwals = JadwalKelas::whereIn('id', $grup->pluck('jadwal_id')->unique())->get()->keyBy('id');

        foreach ($grup as $row) {
            $jadwal = $jadwals->get($row->jadwal_id);
            if (! $jadwal) {
                continue;
            }

            $batasHapus = $jadwal->waktuSelesaiUntuk($row->tanggal_sesi)->addHours(48);
            if ($now->greaterThan($batasHapus)) {
                $totalDihapus += self::where('jadwal_id', $row->jadwal_id)
                    ->whereDate('tanggal_sesi', $row->tanggal_sesi->toDateString())
                    ->delete();
            }
        }

        return $totalDihapus;
    }
}
