<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutLog extends Model
{
    protected $table = 'workout_logs';

    protected $fillable = [
        'member_id',
        'tanggal',
        'nama_gerakan',
        'beban_kg',
        'jumlah_set',
        'jumlah_reps',
        'volume_total',
        'is_pr',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'beban_kg' => 'decimal:2',
            'jumlah_set' => 'integer',
            'jumlah_reps' => 'integer',
            'volume_total' => 'decimal:2',
            'is_pr' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id')->withTrashed();
    }
}
