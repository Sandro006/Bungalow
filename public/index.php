<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Services\AnnulationService;
use Bungalows\Base;
use Bungalows\Domain\Dates;
use Bungalows\Domain\Demande;
use Bungalows\Domain\Evaluation;
use Bungalows\Domain\RefusException;
use Bungalows\Services\DisponibiliteService;
use Bungalows\Models\Bungalow;
use Bungalows\Models\Reservation as ReservationModel;
use Bungalows\Services\ReservationService;
use Bungalows\Services\SejourService;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => Bungalow::liste($db),
        'reservations' => ReservationModel::liste($db),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): Demande
{
    $d = Flight::request()->data;
    return Demande::depuis([
        'id_bungalow' => $d->id_bungalow,
        'nom_client' => $d->nom_client,
        'email' => $d->email,
        'arrivee' => $d->arrivee,
        'depart' => $d->depart,
        'adultes' => $d->adultes,
        'enfants' => $d->enfants,
    ], jourDuFormulaire());
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return Dates::lire($jour) !== null ? $jour : date('Y-m-d');
}

/**
 * Traduit une évaluation en variables attendues par la vue.
 *
 * @return array{erreurs: list<string>, lignes: list<array{0: string, 1: int|string}>, detail: list<array{0: string, 1: int}>, reservable: bool}
 */
function resultatDevis(Evaluation $evaluation): array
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

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $demande = demande();
    $evaluation = SejourService::evaluer(Base::ouvrir(), $demande);

    page([
        'saisie' => $demande->champs(),
        'resultat' => resultatDevis($evaluation),
        'message' => $evaluation->acceptable()
            ? ['type' => 'ok', 'texte' => 'Demande acceptable : devis calculé.']
            : ['type' => 'erreur', 'texte' => 'Demande refusée.'],
    ]);
});

Flight::route('POST /reserver', function () {
    $demande = demande();
    try {
        $reservation = ReservationService::reserver(Base::ouvrir(), $demande);
        page([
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
        page([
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
});

Flight::route('POST /prochaine', function () {
    $d = Flight::request()->data;
    $nuits = max(1, (int) $d->nuits);
    $debut = (string) $d->debut;
    if (Dates::lire($debut) === null) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Date de début invalide.']]);
        return;
    }
    $date = DisponibiliteService::prochaineArrivee(Base::ouvrir(), (int) $d->id_bungalow, $nuits, $debut);
    page(['message' => $date === null
        ? ['type' => 'erreur', 'texte' => 'Aucune arrivée libre dans l’horizon d’un an.']
        : ['type' => 'ok', 'texte' => sprintf('Première arrivée libre : %s pour %d nuit(s).', $date, $nuits)]]);
});

Flight::route('POST /annuler/@id', function ($id) {    try {
        $resultat = AnnulationService::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
        page([
            'message' => [
                'type' => 'ok',
                'texte' => sprintf(
                    'Réservation n°%d annulée : pénalité %s Ar (%d %%), remboursement %s Ar, reste dû %s Ar.',
                    (int) $id,
                    number_format($resultat['penalite'], 0, ',', ' '),
                    $resultat['pourcentage'],
                    number_format($resultat['remboursement'], 0, ',', ' '),
                    number_format($resultat['resteDu'], 0, ',', ' '),
                ),
            ],
        ]);
    } catch (RefusException $e) {
        page(['message' => ['type' => 'erreur', 'texte' => implode(' ', $e->erreurs)]]);
    }
});

Flight::start();
