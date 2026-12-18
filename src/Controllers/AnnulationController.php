<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Services\AnnulationService;

use function Bungalows\Helpers\jour;

/** API de l'annulation d'une réservation. */
final class AnnulationController
{
    /** @return array<string, int> */
    public function annuler(int $id): array
    {
        return AnnulationService::annuler(Base::ouvrir(), $id, jour());
    }
}
