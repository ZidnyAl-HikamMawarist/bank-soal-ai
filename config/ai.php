<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Penyedia AI untuk generator soal
    |--------------------------------------------------------------------------
    |
    | Kosongkan endpoint dan api_token untuk memakai generator offline
    | deterministik (berguna di sekolah tanpa koneksi atau anggaran API).
    |
    */

    'endpoint' => env('AI_GENERATOR_ENDPOINT'),
    'api_token' => env('AI_GENERATOR_TOKEN'),
    'model' => env('AI_GENERATOR_MODEL', 'default'),
    'timeout' => (int) env('AI_GENERATOR_TIMEOUT', 30),
];

