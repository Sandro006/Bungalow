<?php
declare(strict_types=1);

namespace Bungalows\Models;

use PDO;

/** Accès aux périodes de fermeture d'un bungalow. */
final class Fermeture
{
    /** Nombre de fermetures qui partagent au moins une nuit avec la période. */
    public static function compterConflits(PDO $db, int $idBungalow, string $arrivee, string $depart): int
    {
        $requete = $db->prepare(
            'SELECT COUNT(*)
               FROM fermeture
              WHERE id_bungalow = :bungalow
                AND debut < :depart
                AND fin   > :arrivee'
        );
        $requete->execute([
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);
        return (int) $requete->fetchColumn();
    }
}
