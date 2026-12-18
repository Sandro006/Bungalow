<?php
declare(strict_types=1);

namespace Bungalows\Helpers;

use Flight;

/** Écrit une réponse JSON. */
function json(mixed $donnees, int $statut = 200): void
{
    http_response_code($statut);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Rend une vue HTML. */
function vue(string $nom, array $donnees = []): void
{
    Flight::render($nom, $donnees);
}
