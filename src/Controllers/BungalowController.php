<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Domain\Dates;
use Bungalows\Domain\RefusException;
use Bungalows\Models\Bungalow;
use Bungalows\Services\DisponibiliteService;

use function Bungalows\Helpers\champ;

/** API des bungalows : liste et prochaine arrivée libre. */
final class BungalowController
{
    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return Bungalow::liste(Base::ouvrir());
    }

    /** @return array<string, mixed> */
    public function prochaineArrivee(): array
    {
        $nuits = max(1, (int) champ('nuits', 1));
        $debut = (string) champ('debut', '');
        if (Dates::lire($debut) === null) {
            throw new RefusException(['Date de début invalide.']);
        }
        $date = DisponibiliteService::prochaineArrivee(
            Base::ouvrir(),
            (int) champ('id_bungalow', 0),
            $nuits,
            $debut,
        );
        if ($date === null) {
            return [
                'statut' => 404,
                'corps' => ['erreur' => 'Aucune arrivée libre dans l’horizon d’un an.'],
            ];
        }
        return ['arrivee' => $date, 'nuits' => $nuits];
    }
}
