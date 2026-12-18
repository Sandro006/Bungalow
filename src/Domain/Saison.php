<?php
declare(strict_types=1);

namespace Bungalows\Domain;

/** Coefficients de saison et de week-end appliqués à une nuit (R5, R6). */
final class Saison
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;
    public const WEEK_END = 120;

    /**
     * Coefficient de saison d'une nuit, bornes incluses :
     *   haute   : 15 juillet → 15 septembre, 15 décembre → 5 janvier ;
     *   moyenne : 1er mai → 14 juillet, 16 septembre → 30 novembre ;
     *   basse   : le reste.
     */
    public static function coefficient(string $nuit): int
    {
        $mois = (int) substr($nuit, 5, 2);
        $jour = (int) substr($nuit, 8, 2);

        $haute = ($mois === 7 && $jour >= 15)
            || $mois === 8
            || ($mois === 9 && $jour <= 15)
            || ($mois === 12 && $jour >= 15)
            || ($mois === 1 && $jour <= 5);
        if ($haute) {
            return self::HAUTE;
        }

        $moyenne = $mois === 5
            || $mois === 6
            || ($mois === 7 && $jour <= 14)
            || ($mois === 9 && $jour >= 16)
            || $mois === 10
            || $mois === 11;

        return $moyenne ? self::MOYENNE : self::BASSE;
    }

    /** Vrai si la nuit est de haute saison. */
    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }

    /** Coefficient de week-end : les nuits du vendredi et du samedi sont majorées. */
    public static function weekEnd(string $nuit): int
    {
        $jour = (int) Dates::lire($nuit)->format('N'); // 5 = vendredi, 6 = samedi
        return $jour === 5 || $jour === 6 ? self::WEEK_END : 100;
    }
}
