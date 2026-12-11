<?php

namespace App\Models;

use App\Models\Concerns\HasGymAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Trainer extends Authenticatable
{
    use HasFactory, HasGymAccount, Notifiable, SoftDeletes;

    protected $table = 'trainers';

    protected $fillable = [
        'username',
        'password',
        'nama_lengkap',
        'jenis_kelamin',
        'no_hp',
        'email',
        'foto_profil',
        'spesialisasi',
        'tarif_sesi',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tarif_sesi' => 'decimal:2',
        ];
    }

    public function getRoleAttribute(): string
    {
        return 'trainer';
    }

    public function jadwalKelas(): HasMany
    {
        return $this->hasMany(JadwalKelas::class, 'trainer_id');
    }

    public function pengajuanSesi(): HasMany
    {
        return $this->hasMany(PengajuanSesi::class, 'trainer_id');
    }
}
