<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesertaKelas extends Model
{
    protected $table = 'peserta_kelas';

    protected $fillable = [
        'member_id',
        'jadwal_id',
        'tanggal_sesi',
        'transaksi_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sesi' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id')->withTrashed();
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalKelas::class, 'jadwal_id');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}
