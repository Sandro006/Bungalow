<?php
declare(strict_types=1);

namespace Bungalows;

/** Annulation d'une réservation et calcul de la pénalité (R13, R14). */
final class Annulation
{
    /**
     * Pourcentage de pénalité selon le nombre de jours entre l'annulation et
     * l'arrivée. Plus l'annulation est tardive, plus la pénalité est forte.
     */
    public static function pourcentage(int $joursAvant): int
    {
        if ($joursAvant >= 14) {
            return 0;
        }
        if ($joursAvant >= 7) {
            return 30;
        }
        if ($joursAvant >= 2) {
            return 70;
        }
        return 100;
    }
}
