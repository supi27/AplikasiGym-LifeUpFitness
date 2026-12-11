<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeranSequence extends Model
{
    protected $table = 'peran_sequences';

    protected $primaryKey = 'role';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'role',
        'last_number',
    ];

    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }
}
