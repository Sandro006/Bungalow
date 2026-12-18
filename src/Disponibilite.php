<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Domain\Dates;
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
     *
     * $ignorer permet d'écarter une réservation précise : utile pour modifier un
     * séjour existant sans qu'il se bloque lui-même.
     */
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null,
    ): int {
        $parametres = [
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];
        $sql = "SELECT COUNT(*)
                  FROM reservation
                 WHERE id_bungalow = :bungalow
                   AND statut = 'CONFIRMEE'
                   AND arrivee < :depart
                   AND depart  > :arrivee";
        if ($ignorer !== null) {
            $sql .= ' AND id <> :ignorer';
            $parametres['ignorer'] = $ignorer;
        }
        $reservation = $db->prepare($sql);
        $reservation->execute($parametres);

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
    public static function occupe(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null,
    ): bool {
        return self::conflits($db, $idBungalow, $arrivee, $depart, $ignorer) > 0;
    }

    /**
     * Première arrivée libre à partir de $debut pour $nuits consécutives,
     * ou null si aucune ne convient dans l'horizon d'un an.
     */
    public static function prochaineArrivee(PDO $db, int $idBungalow, int $nuits, string $debut): ?string
    {
        if ($nuits < 1 || Dates::lire($debut) === null) {
            return null;
        }
        $horizon = Dates::ajouter($debut, 365);
        for ($jour = $debut; $jour <= $horizon; $jour = Dates::ajouter($jour, 1)) {
            if (!self::occupe($db, $idBungalow, $jour, Dates::ajouter($jour, $nuits))) {
                return $jour;
            }
        }
        return null;
    }
}
