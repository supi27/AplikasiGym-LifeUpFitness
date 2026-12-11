<?php

namespace App\Models;

use App\Models\Concerns\HasGymAccount;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    use HasFactory, HasGymAccount, Notifiable, SoftDeletes;

    protected $table = 'members';

    protected $fillable = [
        'username',
        'password',
        'nama_lengkap',
        'jenis_kelamin',
        'no_hp',
        'email',
        'foto_profil',
        'paket_id',
        'tanggal_mulai',
        'tanggal_berakhir',
        'status',
        'pengingat_h3_dikirim_pada',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
            'pengingat_h3_dikirim_pada' => 'date',
        ];
    }

    public function getRoleAttribute(): string
    {
        return 'member';
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id')->withTrashed();
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'member_id');
    }

    public function pengajuanSesi(): HasMany
    {
        return $this->hasMany(PengajuanSesi::class, 'member_id');
    }

    public function pesertaKelas(): HasMany
    {
        return $this->hasMany(PesertaKelas::class, 'member_id');
    }

    public function getSisaHariAttribute(): int
    {
        if (! $this->tanggal_berakhir) {
            return 0;
        }

        $today = Carbon::today();
        $end = $this->tanggal_berakhir->copy()->startOfDay();

        if ($end->lt($today)) {
            return 0;
        }

        return (int) $today->diffInDays($end);
    }

    public function isHampirHabis(): bool
    {
        $sisa = $this->sisa_hari;

        return $sisa > 0 && $sisa <= 3;
    }

    public function isAktif(): bool
    {
        return $this->sisa_hari > 0 && $this->status === 'aktif';
    }

    /**
     * Hitung progres kartu loyalitas 12x perpanjangan (1 tahun).
     * Kelipatan 12 tampil 12/12 penuh siap klaim; perpanjangan ke-13 otomatis reset ke 1/12 siklus baru.
     *
     * @return array{total: int, siklus: int, terisi: int, penuh: bool, stamps: array<int, string>}
     */
    public function loyaltyProgress(): array
    {
        $riwayat = $this->transaksi()
            ->whereIn('jenis', ['registrasi', 'perpanjangan'])
            ->where('status', 'berhasil')
            ->orderBy('dibayar_pada')
            ->orderBy('id')
            ->get(['dibayar_pada', 'created_at']);

        $total = $riwayat->count();
        if ($total === 0) {
            return [
                'total' => 0,
                'siklus' => 1,
                'terisi' => 0,
                'penuh' => false,
                'stamps' => [],
            ];
        }

        $sisa = $total % 12;
        $terisi = $sisa === 0 ? 12 : $sisa;
        $siklus = (int) ceil($total / 12);

        $stamps = $riwayat->slice($total - $terisi)->values()->map(function ($trx) {
            $tgl = $trx->dibayar_pada ?? $trx->created_at;

            return $tgl ? $tgl->timezone('Asia/Makassar')->format('d/m/y') : 'OK';
        })->all();

        return [
            'total' => $total,
            'siklus' => $siklus,
            'terisi' => $terisi,
            'penuh' => $terisi === 12,
            'stamps' => $stamps,
        ];
    }
}
