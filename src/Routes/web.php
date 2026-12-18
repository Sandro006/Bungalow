<?php
declare(strict_types=1);

use Bungalows\Controllers\HomeController;

$home = new HomeController();

// Page HTML et actions du formulaire.
Flight::route('GET /', fn () => $home->index());
Flight::route('POST /devis', fn () => $home->devis());
Flight::route('POST /reserver', fn () => $home->reserver());
Flight::route('POST /prochaine', fn () => $home->prochaine());
Flight::route('POST /annuler/@id', fn (string $id) => $home->annuler((int) $id));
