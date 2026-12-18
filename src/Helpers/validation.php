<?php
declare(strict_types=1);

namespace Bungalows\Helpers;

use Bungalows\Domain\Dates;
use Bungalows\Domain\Demande;
use Flight;

/** Lit un champ du corps POST ou de la chaîne de requête. */
function champ(string $nom, mixed $defaut = null): mixed
{
    $data = Flight::request()->data->getData();
    if (array_key_exists($nom, $data)) {
        return $data[$nom];
    }
    $query = Flight::request()->query->getData();
    return array_key_exists($nom, $query) ? $query[$nom] : $defaut;
}

/** Date du jour simulée, ou vraie date du jour si le champ est absent ou invalide. */
function jour(): string
{
    $jour = trim((string) champ('jour', ''));
    return Dates::lire($jour) !== null ? $jour : date('Y-m-d');
}

/** Demande de séjour construite depuis la requête. */
function demande(): Demande
{
    return Demande::depuis([
        'id_bungalow' => champ('id_bungalow', 0),
        'nom_client' => champ('nom_client', ''),
        'email' => champ('email', ''),
        'arrivee' => champ('arrivee', ''),
        'depart' => champ('depart', ''),
        'adultes' => champ('adultes', 0),
        'enfants' => champ('enfants', 0),
    ], jour());
}
