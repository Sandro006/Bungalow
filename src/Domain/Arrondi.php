<?php
declare(strict_types=1);

namespace Bungalows\Domain;

/**
 * Arrondis en entiers, sans nombre à virgule.
 *
 * Les montants sont en ariary : il n'y a pas de centime. Pour arrondir à
 * l'entier le plus proche (0,5 vers le haut), on ajoute la moitié du diviseur
 * avant la division entière.
 */
final class Arrondi
{
    /** Quotient arrondi à l'entier le plus proche, 0,5 vers le haut. */
    public static function quotient(int $numerateur, int $denominateur): int
    {
        return intdiv($numerateur + intdiv($denominateur, 2), $denominateur);
    }

    /** Pourcentage d'un montant, arrondi à l'ariary le plus proche. */
    public static function pourcent(int $montant, int $pourcentage): int
    {
        return self::quotient($montant * $pourcentage, 100);
    }

    /** Millier d'ariary immédiatement supérieur (ou égal). */
    public static function millierSuperieur(int $montant): int
    {
        return intdiv($montant + 999, 1000) * 1000;
    }
}
