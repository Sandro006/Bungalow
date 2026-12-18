<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Domain\Dates;
use Bungalows\Domain\Evaluation;
use Bungalows\Domain\RefusException;
use Bungalows\Models\Bungalow;
use Bungalows\Models\Reservation as ReservationModel;
use Bungalows\Services\AnnulationService;
use Bungalows\Services\DisponibiliteService;
use Bungalows\Services\ReservationService;
use Bungalows\Services\SejourService;

use function Bungalows\Helpers\champ;
use function Bungalows\Helpers\demande;
use function Bungalows\Helpers\jour;
use function Bungalows\Helpers\vue;

/** Contrôleur des pages HTML (le service JSON est dans les autres contrôleurs). */
final class HomeController
{
    public function index(): void
    {
        $this->afficher();
    }

    public function devis(): void
    {
        $demande = demande();
        $evaluation = SejourService::evaluer(Base::ouvrir(), $demande);

        $this->afficher([
            'saisie' => $demande->champs(),
            'resultat' => $this->resultatDevis($evaluation),
            'message' => $evaluation->acceptable()
                ? ['type' => 'ok', 'texte' => 'Demande acceptable : devis calculé.']
                : ['type' => 'erreur', 'texte' => 'Demande refusée.'],
        ]);
    }

    public function reserver(): void
    {
        $demande = demande();
        try {
            $reservation = ReservationService::reserver(Base::ouvrir(), $demande);
            $this->afficher([
                'saisie' => $demande->champs(),
                'message' => [
                    'type' => 'ok',
                    'texte' => sprintf(
                        'Réservation n°%d enregistrée : acompte de %s Ar versé.',
                        $reservation['id'],
                        number_format($reservation['devis']->acompte, 0, ',', ' '),
                    ),
                ],
            ]);
        } catch (RefusException $e) {
            $this->afficher([
                'saisie' => $demande->champs(),
                'resultat' => [
                    'erreurs' => $e->erreurs,
                    'lignes' => [],
                    'detail' => [],
                    'reservable' => false,
                ],
                'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
            ]);
        }
    }

    public function annuler(int $id): void
    {
        try {
            $resultat = AnnulationService::annuler(Base::ouvrir(), $id, jour());
            $this->afficher([
                'message' => [
                    'type' => 'ok',
                    'texte' => sprintf(
                        'Réservation n°%d annulée : pénalité %s Ar (%d %%), remboursement %s Ar, reste dû %s Ar.',
                        $id,
                        number_format($resultat['penalite'], 0, ',', ' '),
                        $resultat['pourcentage'],
                        number_format($resultat['remboursement'], 0, ',', ' '),
                        number_format($resultat['resteDu'], 0, ',', ' '),
                    ),
                ],
            ]);
        } catch (RefusException $e) {
            $this->afficher(['message' => ['type' => 'erreur', 'texte' => implode(' ', $e->erreurs)]]);
        }
    }

    public function prochaine(): void
    {
        $nuits = max(1, (int) champ('nuits', 1));
        $debut = (string) champ('debut', '');
        if (Dates::lire($debut) === null) {
            $this->afficher(['message' => ['type' => 'erreur', 'texte' => 'Date de début invalide.']]);
            return;
        }
        $date = DisponibiliteService::prochaineArrivee(
            Base::ouvrir(),
            (int) champ('id_bungalow', 0),
            $nuits,
            $debut,
        );
        $this->afficher([
            'message' => $date === null
                ? ['type' => 'erreur', 'texte' => 'Aucune arrivée libre dans l’horizon d’un an.']
                : ['type' => 'ok', 'texte' => sprintf('Première arrivée libre : %s pour %d nuit(s).', $date, $nuits)],
        ]);
    }

    /** Affiche la page avec les valeurs par défaut et les données de la base. */
    private function afficher(array $extra = []): void
    {
        $db = Base::ouvrir();
        vue('accueil', $extra + [
            'bungalows' => Bungalow::liste($db),
            'reservations' => ReservationModel::liste($db),
            'jour' => jour(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
        ]);
    }

    /**
     * Traduit une évaluation en variables attendues par la vue.
     *
     * @return array{erreurs: list<string>, lignes: list<array{0: string, 1: int|string}>, detail: list<array{0: string, 1: int}>, reservable: bool}
     */
    private function resultatDevis(Evaluation $evaluation): array
    {
        $lignes = [];
        $detail = [];
        $devis = $evaluation->devis;
        if ($devis !== null) {
            $lignes[] = ['Nuits', $devis->nuits() . ' nuit(s)'];
            $lignes[] = ['Sous-total', $devis->sousTotal];
            if ($devis->remise > 0) {
                $lignes[] = [sprintf('Remise %s (%d %%)', $devis->remiseType, $devis->remisePourcentage), $devis->remise];
            }
            $lignes[] = ['Net', $devis->net];
            $lignes[] = ['Taxe de séjour (payée sur place)', $devis->taxe];
            $lignes[] = ['Total', $devis->total];
            $lignes[] = [
                $devis->acompteEntier ? 'Acompte (net entier, arrivée dans moins de 7 jours)' : 'Acompte à verser',
                $devis->acompte,
            ];
            $detail = $devis->detailPaires();
        }

        return [
            'erreurs' => $evaluation->erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => $evaluation->acceptable(),
        ];
    }
}
