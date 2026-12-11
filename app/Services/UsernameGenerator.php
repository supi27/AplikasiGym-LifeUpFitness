<?php

namespace App\Services;

use App\Models\PeranSequence;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UsernameGenerator
{
    private const PREFIXES = [
        'admin' => 'ADM',
        'trainer' => 'TR',
        'member' => 'MR',
    ];

    public static function generate(string $role): string
    {
        if (! isset(self::PREFIXES[$role])) {
            throw new InvalidArgumentException("Peran tidak valid: {$role}");
        }

        $prefix = self::PREFIXES[$role];

        return DB::transaction(function () use ($role, $prefix): string {
            $sequence = PeranSequence::where('role', $role)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = PeranSequence::create([
                    'role' => $role,
                    'last_number' => 0,
                ]);
                $sequence = PeranSequence::where('role', $role)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $sequence->increment('last_number');
            $sequence->refresh();

            $number = str_pad((string) $sequence->last_number, 3, '0', STR_PAD_LEFT);

            return $prefix.$number;
        });
    }
}
