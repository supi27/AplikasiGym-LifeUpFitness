<?php

use App\Models\Admin;
use App\Models\Member;
use App\Models\Trainer;

return [
    'defaults' => [
        'guard' => env('AUTH_GUARD', 'member'),
        'passwords' => 'members',
    ],

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
        'trainer' => [
            'driver' => 'session',
            'provider' => 'trainers',
        ],
        'member' => [
            'driver' => 'session',
            'provider' => 'members',
        ],
    ],

    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
        'trainers' => [
            'driver' => 'eloquent',
            'model' => Trainer::class,
        ],
        'members' => [
            'driver' => 'eloquent',
            'model' => Member::class,
        ],
    ],

    'passwords' => [
        'members' => [
            'provider' => 'members',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
