<?php
declare(strict_types=1);

namespace Bungalows\Domain;

use Bungalows\Models\Bungalow;

/** Règles de validité d'une demande de séjour (R1, R3, R4). */
final class Validation
{
    /**
     * Contrôle une demande. Une date invalide arrête les contrôles : seule
     * cette erreur est alors signalée. Sinon, tous les refus se cumulent.
     *
     * @return list<string> messages de refus, vide si la demande est valide
     */
    public static function controler(Demande $demande, ?Bungalow $bungalow): array
    {
        $erreurs = [];
        $arrivee = Dates::lire($demande->arrivee);
        $depart = Dates::lire($demande->depart);

        if ($arrivee === null) {
            $erreurs[] = "La date d'arrivée n'est pas une date valide (AAAA-MM-JJ).";
        }
        if ($depart === null) {
            $erreurs[] = "La date de départ n'est pas une date valide (AAAA-MM-JJ).";
        }
        if ($arrivee === null || $depart === null) {
            return $erreurs;
        }

        if ($demande->arrivee < $demande->jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($demande->depart <= $demande->arrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }
        if ($demande->nuits() > 30) {
            $erreurs[] = 'Un séjour dure 30 nuits au plus.';
        }
        if ($demande->adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($bungalow === null) {
            $erreurs[] = 'Bungalow inconnu.';
        } elseif ($demande->places() > $bungalow->capacite) {
            $erreurs[] = sprintf(
                'Capacité dépassée : %d place(s) demandée(s), %d disponible(s).',
                $demande->places(),
                $bungalow->capacite,
            );
        }

        return $erreurs;
    }
}
