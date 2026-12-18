<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Bungalow;
use Bungalows\Dates;
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Validation;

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
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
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

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $demande = demande();
    $db = Base::ouvrir();
    $bungalow = Bungalow::trouver($db, $demande->idBungalow);
    $erreurs = Validation::controler($demande, $bungalow);
    if ($erreurs === []
        && Disponibilite::occupe($db, $demande->idBungalow, $demande->arrivee, $demande->depart)
    ) {
        $erreurs[] = 'Bungalow indisponible : une réservation ou une fermeture couvre cette période.';
    }

    page([
        'saisie' => $demande->champs(),
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : ['type' => 'erreur', 'texte' => 'Demande refusée.'],
    ]);
});

// À AJOUTER ENSUITE (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
