<?php
declare(strict_types=1);

use Bungalows\Controllers\HomeController;

$home = new HomeController();

// Pages HTML et actions des formulaires.
Flight::route('GET /', fn () => $home->index());
Flight::route('GET /devis', fn () => $home->devisForm());
Flight::route('POST /devis', fn () => $home->devis());
Flight::route('POST /reserver', fn () => $home->reserver());
Flight::route('GET /prochaine', fn () => $home->prochaineForm());
Flight::route('POST /prochaine', fn () => $home->prochaine());
Flight::route('POST /annuler/@id', fn (string $id) => $home->annuler((int) $id));
