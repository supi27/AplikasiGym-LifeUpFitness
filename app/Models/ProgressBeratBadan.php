<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressBeratBadan extends Model
{
    protected $table = 'progress_berat_badan';

    protected $fillable = [
        'member_id',
        'tanggal',
        'berat_kg',
        'tinggi_cm',
        'bmi',
        'target_kg',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'berat_kg' => 'decimal:2',
            'tinggi_cm' => 'decimal:2',
            'bmi' => 'decimal:1',
            'target_kg' => 'decimal:2',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id')->withTrashed();
    }
}
