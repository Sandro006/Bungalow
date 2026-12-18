<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Disponibilité d'un bungalow sur une période (R2). */
final class Disponibilite
{
    /**
     * Nombre de séjours confirmés et de fermetures qui partagent au moins une
     * nuit avec la période.
     *
     * Deux périodes [a1, d1) et [a2, d2) se chevauchent si a1 < d2 ET a2 < d1 :
     * le jour du départ n'est pas une nuit, une arrivée le jour d'un départ passe.
     * Les fermetures utilisent exactement les mêmes bornes que les réservations.
     */
    public static function conflits(PDO $db, int $idBungalow, string $arrivee, string $depart): int
    {
        $reservation = $db->prepare(
            "SELECT COUNT(*)
               FROM reservation
              WHERE id_bungalow = :bungalow
                AND statut = 'CONFIRMEE'
                AND arrivee < :depart
                AND depart  > :arrivee"
        );
        $reservation->execute([
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        $fermeture = $db->prepare(
            'SELECT COUNT(*)
               FROM fermeture
              WHERE id_bungalow = :bungalow
                AND debut < :depart
                AND fin   > :arrivee'
        );
        $fermeture->execute([
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        return (int) $reservation->fetchColumn() + (int) $fermeture->fetchColumn();
    }

    /** Vrai si au moins une nuit de la période est déjà prise. */
    public static function occupe(PDO $db, int $idBungalow, string $arrivee, string $depart): bool
    {
        return self::conflits($db, $idBungalow, $arrivee, $depart) > 0;
    }
}
