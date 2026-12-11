<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AspirasiPesan extends Model
{
    protected $table = 'aspirasi_pesan';

    protected $fillable = [
        'aspirasi_id',
        'pengirim_role',
        'pengirim_id',
        'nama_pengirim',
        'pesan',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function aspirasi(): BelongsTo
    {
        return $this->belongsTo(Aspirasi::class, 'aspirasi_id');
    }
}
