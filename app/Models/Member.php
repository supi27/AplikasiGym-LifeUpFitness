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
}
