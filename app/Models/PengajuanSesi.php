<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanSesi extends Model
{
    protected $table = 'pengajuan_sesi';

    protected $fillable = [
        'member_id',
        'trainer_id',
        'tanggal_sesi',
        'jam_mulai',
        'jumlah_sesi',
        'catatan',
        'harga',
        'status',
        'alasan_penolakan',
        'dikonfirmasi_pada',
        'sesi_selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sesi' => 'date',
            'jumlah_sesi' => 'integer',
            'harga' => 'decimal:2',
            'dikonfirmasi_pada' => 'datetime',
            'sesi_selesai_pada' => 'datetime',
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

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'pengajuan_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'sukses' => 'Sukses (Aktif)',
            'selesai' => 'Sesi Selesai',
            'pending' => 'Pending (Gagal Bayar)',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
