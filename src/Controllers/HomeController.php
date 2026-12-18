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
        $this->afficherAccueil();
    }

    public function devisForm(): void
    {
        $this->afficherDevis();
    }

    public function devis(): void
    {
        $demande = demande();
        $evaluation = SejourService::evaluer(Base::ouvrir(), $demande);

        $this->afficherDevis([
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
            $this->afficherAccueil([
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
            $this->afficherDevis([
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
            $this->afficherAccueil([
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
            $this->afficherAccueil(['message' => ['type' => 'erreur', 'texte' => implode(' ', $e->erreurs)]]);
        }
    }

    public function prochaineForm(): void
    {
        $this->afficherProchaine();
    }

    public function prochaine(): void
    {
        $idBungalow = (int) champ('id_bungalow', 1);
        $nuits = max(1, (int) champ('nuits', 1));
        $debut = (string) champ('debut', '');
        if (Dates::lire($debut) === null) {
            $this->afficherProchaine([
                'idBungalow' => $idBungalow,
                'nuits' => $nuits,
                'debut' => $debut,
                'message' => ['type' => 'erreur', 'texte' => 'Date de début invalide.'],
            ]);
            return;
        }
        $date = DisponibiliteService::prochaineArrivee(
            Base::ouvrir(),
            $idBungalow,
            $nuits,
            $debut,
        );
        $this->afficherProchaine([
            'idBungalow' => $idBungalow,
            'nuits' => $nuits,
            'debut' => $debut,
            'message' => $date === null
                ? ['type' => 'erreur', 'texte' => 'Aucune arrivée libre dans l’horizon d’un an.']
                : ['type' => 'ok', 'texte' => sprintf('Première arrivée libre : %s pour %d nuit(s).', $date, $nuits)],
        ]);
    }

    /** Affiche la page d'accueil (liste des réservations uniquement). */
    private function afficherAccueil(array $extra = []): void
    {
        $db = Base::ouvrir();
        vue('accueil', $extra + [
            'pageActive' => 'accueil',
            'reservations' => ReservationModel::liste($db),
            'jour' => jour(),
            'message' => null,
        ]);
    }

    /** Affiche la page dédiée au formulaire de séjour et au devis. */
    private function afficherDevis(array $extra = []): void
    {
        $db = Base::ouvrir();
        vue('devis', $extra + [
            'pageActive' => 'devis',
            'bungalows' => Bungalow::liste($db),
            'jour' => jour(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
        ]);
    }

    /** Affiche la page dédiée à la recherche de prochaine arrivée libre. */
    private function afficherProchaine(array $extra = []): void
    {
        $db = Base::ouvrir();
        $jourCourant = jour();
        vue('prochaine', $extra + [
            'pageActive' => 'prochaine',
            'bungalows' => Bungalow::liste($db),
            'jour' => $jourCourant,
            'idBungalow' => 1,
            'nuits' => 3,
            'debut' => $jourCourant,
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
