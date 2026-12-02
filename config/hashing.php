<?php

return [
    'driver' => env('HASH_DRIVER', 'argon'),
    'argon' => [
        'memory' => 65536,
        'threads' => 1,
        'time' => 4,
        'verify' => true,
    ],
    'rehash_on_login' => true,
];
