<?php
declare(strict_types=1);

namespace Bungalows;

/** Annulation d'une réservation et calcul de la pénalité (R13, R14). */
final class Annulation
{
    /**
     * Pourcentage de pénalité selon le nombre de jours entre l'annulation et
     * l'arrivée. Plus l'annulation est tardive, plus la pénalité est forte.
     * En haute saison (nuit d'arrivée), les seuils sont doublés (R14).
     */
    public static function pourcentage(int $joursAvant, bool $hauteSaison = false): int
    {
        $seuil0 = $hauteSaison ? 28 : 14;
        $seuil30 = $hauteSaison ? 14 : 7;
        $seuil70 = $hauteSaison ? 4 : 2;

        if ($joursAvant >= $seuil0) {
            return 0;
        }
        if ($joursAvant >= $seuil30) {
            return 30;
        }
        if ($joursAvant >= $seuil70) {
            return 70;
        }
        return 100;
    }
}
