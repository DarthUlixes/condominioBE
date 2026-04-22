<?php

declare(strict_types=1);

$jsonPath = dirname(__DIR__, 2).'/vendor/laravel-lang/lang/locales/es/php.json';
if (! is_file($jsonPath)) {
    return require dirname(__DIR__).'/en/pagination.php';
}

/** @var array<string, string> $flat */
$flat = json_decode(file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

return [
    'previous' => $flat['previous'] ?? '&laquo; Anterior',
    'next' => $flat['next'] ?? 'Siguiente &raquo;',
];
