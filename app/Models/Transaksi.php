<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'kode_transaksi',
        'member_id',
        'jenis',
        'paket_id',
        'pengajuan_id',
        'jadwal_id',
        'nominal',
        'metode',
        'status',
        'order_id',
        'gateway_ref',
        'qr_payload',
        'kedaluwarsa_pada',
        'dibayar_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'kedaluwarsa_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id')->withTrashed();
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id')->withTrashed();
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanSesi::class, 'pengajuan_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalKelas::class, 'jadwal_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            'registrasi' => 'Registrasi Member',
            'perpanjangan' => 'Perpanjangan Paket',
            'sesi_trainer' => 'Sesi Trainer',
            'kelas' => 'Pembayaran Kelas',
            default => ucfirst($this->jenis),
        };
    }
}
