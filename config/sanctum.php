<?php

use Laravel\Sanctum\Sanctum;

return [

    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        Sanctum::currentApplicationUrlWithPort(),
    ))),

    'guard' => ['web'],

    /*
    | Minutos hasta que el token API deje de ser válido.
    | null = no caduca por tiempo (solo al cerrar sesión o cambiar contraseña).
    | Ejemplo: 10080 = 7 días.
    */
    'expiration' => (static function () {
        $raw = env('SANCTUM_TOKEN_EXPIRATION');
        if ($raw === null || $raw === '') {
            return null;
        }

        return (int) $raw;
    })(),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],

];
