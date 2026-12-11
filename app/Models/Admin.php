<?php

namespace App\Models;

use App\Models\Concerns\HasGymAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use HasFactory, HasGymAccount, Notifiable, SoftDeletes;

    protected $table = 'admins';

    protected $fillable = [
        'username',
        'password',
        'nama_lengkap',
        'title',
        'jenis_kelamin',
        'no_hp',
        'email',
        'foto_profil',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function getRoleAttribute(): string
    {
        return 'admin';
    }

    public function isOwner(): bool
    {
        return strcasecmp(trim((string) $this->title), 'Owner') === 0;
    }

    public function getTitleLabelAttribute(): string
    {
        return trim((string) $this->title) !== '' ? $this->title : 'Admin 1';
    }

    public function pengumuman(): HasMany
    {
        return $this->hasMany(Pengumuman::class, 'admin_id');
    }
}
