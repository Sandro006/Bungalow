<?php
declare(strict_types=1);

use Bungalows\Controllers\AnnulationController;
use Bungalows\Controllers\BungalowController;
use Bungalows\Controllers\DevisController;
use Bungalows\Controllers\ReservationController;
use Bungalows\Middleware\JsonMiddleware;

$bungalows = new BungalowController();
$devis = new DevisController();
$reservations = new ReservationController();
$annulations = new AnnulationController();

// Bungalows et bonus A.
Flight::route('GET /api/bungalows', fn () => JsonMiddleware::traiter(fn () => $bungalows->index()));
Flight::route('GET /api/bungalows/prochaine-arrivee', fn () => JsonMiddleware::traiter(fn () => $bungalows->prochaineArrivee()));

// Devis.
Flight::route('POST /api/devis', fn () => JsonMiddleware::traiter(fn () => $devis->calculer()));

// Réservations et annulations.
Flight::route('GET /api/reservations', fn () => JsonMiddleware::traiter(fn () => $reservations->index()));
Flight::route('POST /api/reservations', fn () => JsonMiddleware::traiter(fn () => $reservations->creer()));
Flight::route('POST /api/reservations/@id/annulation', fn (string $id) => JsonMiddleware::traiter(fn () => $annulations->annuler((int) $id)));
