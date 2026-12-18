<?php
declare(strict_types=1);

/** Configuration générale de l'application. */
$racine = dirname(__DIR__, 2);
$env = is_file($racine . '/.env') ? (parse_ini_file($racine . '/.env') ?: []) : [];

return [
    'racine' => $racine,
    'vues' => $racine . '/app/views',
    'debug' => filter_var($env['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOL),
];
