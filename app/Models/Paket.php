<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Paket extends Model
{
    use SoftDeletes;

    protected $table = 'paket';

    protected $fillable = [
        'nama_paket',
        'harga',
        'durasi_hari',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'durasi_hari' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'paket_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'paket_id');
    }

    public function jadwalKelas(): BelongsToMany
    {
        return $this->belongsToMany(JadwalKelas::class, 'paket_jadwal_kelas', 'paket_id', 'jadwal_kelas_id')
            ->withTimestamps();
    }
}
