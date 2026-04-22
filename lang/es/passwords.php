<?php

declare(strict_types=1);

$jsonPath = dirname(__DIR__, 2).'/vendor/laravel-lang/lang/locales/es/php.json';
if (! is_file($jsonPath)) {
    return require dirname(__DIR__).'/en/passwords.php';
}

/** @var array<string, string> $flat */
$flat = json_decode(file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

return [
    'reset' => $flat['reset'] ?? 'Su contraseña ha sido restablecida.',
    'sent' => $flat['sent'] ?? 'Hemos enviado el enlace de recuperación por correo.',
    'throttled' => $flat['throttled'] ?? 'Por favor espere antes de intentar de nuevo.',
    'token' => $flat['token'] ?? 'El token de restablecimiento de contraseña no es válido.',
    'user' => $flat['user'] ?? 'No encontramos ningún usuario con ese correo electrónico.',
];
