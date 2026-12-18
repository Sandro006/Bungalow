<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Models\Reservation as ReservationModel;
use Bungalows\Services\ReservationService;

use function Bungalows\Helpers\demande;

/** API des réservations. */
final class ReservationController
{
    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return ReservationModel::liste(Base::ouvrir());
    }

    /** @return array<string, mixed> */
    public function creer(): array
    {
        $demande = demande();
        $reservation = ReservationService::reserver(Base::ouvrir(), $demande);

        return [
            'statut' => 201,
            'corps' => [
                'id' => $reservation['id'],
                'devis' => $reservation['devis']->versTableau(),
            ],
        ];
    }
}
