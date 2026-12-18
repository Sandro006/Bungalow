<?php
declare(strict_types=1);

// Point d'entrée unique : php -S localhost:8000 -t public
require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../src/Config/app.php';

Flight::set('flight.views.path', $config['vues']);
Flight::set('flight.log_errors', true);

require __DIR__ . '/../src/Routes/web.php';
require __DIR__ . '/../src/Routes/api.php';

Flight::start();
