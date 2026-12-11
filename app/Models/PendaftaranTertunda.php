<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranTertunda extends Model
{
    protected $table = 'pendaftaran_tertunda';

    protected $fillable = [
        'order_id',
        'session_token',
        'nama_lengkap',
        'no_hp',
        'email',
        'jenis_kelamin',
        'paket_id',
        'password_hash',
        'nominal',
        'qr_payload',
        'status',
        'created_username',
        'created_member_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id')->withTrashed();
    }
}
