<?php
declare(strict_types=1);

/** Configuration de la base SQLite. */
$racine = dirname(__DIR__, 2);
$env = is_file($racine . '/.env') ? (parse_ini_file($racine . '/.env') ?: []) : [];

return [
    'chemin' => $racine . '/' . ($env['DB_PATH'] ?? 'data/bungalows.sqlite'),
    'schema' => $racine . '/schema.sql',
    'seed' => $racine . '/seed.sql',
];
