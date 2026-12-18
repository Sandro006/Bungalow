<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Domain\Demande;
use Bungalows\Domain\Evaluation;
use Bungalows\Domain\Validation;
use Bungalows\Models\Bungalow;
use PDO;

/** Analyse complète d'une demande de séjour : validité, minimum, disponibilité, devis. */
final class Sejour
{
    /**
     * Ordre des contrôles (section 2.4) :
     *   1. validité de la demande (R1, R3, R4) ;
     *   2. séjour minimal (R7) et disponibilité (R2), qui peuvent se cumuler ;
     *   3. calcul du devis (R5, R6, R8 à R12).
     *
     * $verifierDisponibilite à false sert aux essais ou au calcul d'un devis
     * sans réserver.
     */
    public static function evaluer(PDO $db, Demande $demande, bool $verifierDisponibilite = true): Evaluation
    {
        $bungalow = Bungalow::trouver($db, $demande->idBungalow);
        $erreurs = Validation::controler($demande, $bungalow);
        if ($erreurs !== []) {
            return new Evaluation($erreurs);
        }

        $tarification = new Tarification($bungalow->prixBase);
        $nuits = $demande->nuits();
        $minimum = $tarification->sejourMinimal($demande->arrivee, $demande->depart);

        $prixPossible = true;
        if ($nuits < $minimum) {
            $erreurs[] = sprintf(
                'Séjour minimal non respecté : %d nuit(s) minimum pour cette période, %d demandée(s).',
                $minimum,
                $nuits,
            );
            $prixPossible = false;
        }

        if ($verifierDisponibilite
            && Disponibilite::occupe($db, $demande->idBungalow, $demande->arrivee, $demande->depart)
        ) {
            $erreurs[] = 'Bungalow indisponible : une réservation ou une fermeture couvre cette période.';
        }

        return new Evaluation(
            $erreurs,
            $prixPossible ? $tarification->devis($db, $demande) : null,
        );
    }
}
