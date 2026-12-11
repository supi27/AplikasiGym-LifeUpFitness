<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalKelas extends Model
{
    public const DAY_ISO_MAP = [
        'Senin' => 1,
        'Selasa' => 2,
        'Rabu' => 3,
        'Kamis' => 4,
        'Jumat' => 5,
        'Sabtu' => 6,
        'Minggu' => 7,
    ];

    protected $table = 'jadwal_kelas';

    protected $fillable = [
        'trainer_id',
        'nama_kelas',
        'hari',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'kapasitas',
        'biaya',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kapasitas' => 'integer',
            'biaya' => 'decimal:2',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'trainer_id')->withTrashed();
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaKelas::class, 'jadwal_id');
    }

    public function forumPesan(): HasMany
    {
        return $this->hasMany(ForumKelasPesan::class, 'jadwal_id');
    }

    public function pakets(): BelongsToMany
    {
        return $this->belongsToMany(Paket::class, 'paket_jadwal_kelas', 'jadwal_kelas_id', 'paket_id')
            ->withTimestamps();
    }

    /**
     * Hitung tanggal sesi aktif:
     * - Jika Admin mengisi tanggal khusus (event 1x), gunakan tanggal tersebut.
     * - Jika jadwal mingguan (tanggal = null), hitung tanggal terdekat untuk hari tsb;
     *   bila hari ini cocok namun jam_selesai sudah lewat, otomatis maju ke minggu depan.
     */
    public function sesiAktifTanggal(?Carbon $now = null): Carbon
    {
        $now = ($now ? $now->copy() : Carbon::now());

        if ($this->tanggal !== null) {
            return $this->tanggal->copy()->startOfDay();
        }

        $targetIso = self::DAY_ISO_MAP[$this->hari] ?? 1;
        $candidate = $now->copy()->startOfDay();
        $diff = ($targetIso - $candidate->dayOfWeekIso + 7) % 7;
        $candidate->addDays($diff);

        if ($now->greaterThan($this->waktuSelesaiUntuk($candidate))) {
            $candidate->addWeek();
        }

        return $candidate;
    }

    public function waktuSelesaiUntuk(Carbon|string $tanggal): Carbon
    {
        $dateStr = $tanggal instanceof Carbon ? $tanggal->format('Y-m-d') : (string) $tanggal;
        $jam = substr((string) $this->jam_selesai, 0, 5);

        return Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$jam}");
    }

    public function sudahBerakhir(?Carbon $now = null): bool
    {
        if ($this->tanggal === null) {
            return false;
        }

        $now = $now ?? Carbon::now();

        return $now->greaterThan($this->waktuSelesaiUntuk($this->tanggal));
    }

    public function pesertaSesiAktifCount(?Carbon $now = null): int
    {
        $tanggalAktif = $this->sesiAktifTanggal($now)->toDateString();

        return $this->peserta()
            ->whereDate('tanggal_sesi', $tanggalAktif)
            ->count();
    }

    /**
     * Evaluasi status pendaftaran & akses forum kelas untuk seorang member:
     * - registered_active: true jika terdaftar pada sesi aktif yang belum berakhir.
     * - forum_access: 'write' (sesi aktif), 'read_only' (<= 24 jam pasca sesi selesai), atau 'none'.
     *
     * @return array{registered_active: bool, forum_access: string, forum_tanggal: ?string, read_only_until: ?Carbon}
     */
    public function statusMember(int $memberId, ?Carbon $now = null): array
    {
        $now = $now ?? Carbon::now();
        $activeDate = $this->sesiAktifTanggal($now)->toDateString();

        if (! $this->sudahBerakhir($now)) {
            $activeReg = $this->peserta()
                ->where('member_id', $memberId)
                ->whereDate('tanggal_sesi', $activeDate)
                ->first();

            if ($activeReg) {
                return [
                    'registered_active' => true,
                    'forum_access' => 'write',
                    'forum_tanggal' => $activeDate,
                    'read_only_until' => null,
                ];
            }
        }

        // Cek apakah ada sesi terbaru yang baru saja berakhir dalam 24 jam terakhir (read-only)
        $riwayat = $this->peserta()
            ->where('member_id', $memberId)
            ->whereNotNull('tanggal_sesi')
            ->orderByDesc('tanggal_sesi')
            ->limit(3)
            ->get();

        foreach ($riwayat as $reg) {
            $endAt = $this->waktuSelesaiUntuk($reg->tanggal_sesi);
            $readOnlyUntil = $endAt->copy()->addHours(24);

            if ($now->greaterThan($endAt) && $now->lessThanOrEqualTo($readOnlyUntil)) {
                return [
                    'registered_active' => false,
                    'forum_access' => 'read_only',
                    'forum_tanggal' => $reg->tanggal_sesi->toDateString(),
                    'read_only_until' => $readOnlyUntil,
                ];
            }
        }

        return [
            'registered_active' => false,
            'forum_access' => 'none',
            'forum_tanggal' => null,
            'read_only_until' => null,
        ];
    }

    public static function namaHariDariTanggal(Carbon|string $tanggal): string
    {
        $c = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        return match ($c->dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => 'Senin',
        };
    }
}
