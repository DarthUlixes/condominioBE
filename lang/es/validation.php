<?php

declare(strict_types=1);

/**
 * Traducciones de validación en español, generadas a partir de
 * vendor/laravel-lang/lang/locales/es/php.json (claves con puntos → anidadas).
 */
$jsonPath = dirname(__DIR__, 2).'/vendor/laravel-lang/lang/locales/es/php.json';
if (! is_file($jsonPath)) {
    return require dirname(__DIR__).'/en/validation.php';
}

/** @var array<string, string> $flat */
$flat = json_decode(file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

/* Mensajes que no pertenecen a validation.php de Laravel */
foreach (['failed', 'throttle', 'reset', 'sent', 'throttled', 'token', 'user', 'previous', 'next'] as $k) {
    unset($flat[$k]);
}
/* "password" plano es de auth; las reglas Password::defaults() usan password.* */
unset($flat['password']);

uksort($flat, static fn (string $a, string $b): int => substr_count($b, '.') <=> substr_count($a, '.'));

$nested = [];
foreach ($flat as $key => $value) {
    $segments = explode('.', (string) $key);
    $node = &$nested;
    foreach ($segments as $i => $seg) {
        if ($i === count($segments) - 1) {
            $node[$seg] = $value;
        } else {
            if (! isset($node[$seg]) || ! is_array($node[$seg])) {
                $node[$seg] = [];
            }
            $node = &$node[$seg];
        }
    }
    unset($node);
}

$en = require dirname(__DIR__).'/en/validation.php';

return array_replace_recursive($en, $nested);
