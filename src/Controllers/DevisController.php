<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Services\SejourService;

use function Bungalows\Helpers\demande;

/** API du calcul de devis. */
final class DevisController
{
    /** @return array<string, mixed> */
    public function calculer(): array
    {
        $demande = demande();
        $evaluation = SejourService::evaluer(Base::ouvrir(), $demande);

        return [
            'statut' => $evaluation->acceptable() ? 200 : 422,
            'corps' => [
                'erreurs' => $evaluation->erreurs,
                'devis' => $evaluation->devis?->versTableau(),
            ],
        ];
    }
}
