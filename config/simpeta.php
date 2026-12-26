<?php

return [

    /*
    | Akun administrator pertama, dibuat oleh `php artisan db:seed`.
    | Kata sandi tidak punya nilai bawaan supaya tidak ada akun yang mudah ditebak.
    */
    'admin' => [
        'name' => env('SIMPETA_ADMIN_NAME', 'Administrator'),
        'username' => env('SIMPETA_ADMIN_USERNAME', 'admin'),
        'email' => env('SIMPETA_ADMIN_EMAIL', 'admin@bps.go.id'),
        'password' => env('SIMPETA_ADMIN_PASSWORD'),
    ],

];
