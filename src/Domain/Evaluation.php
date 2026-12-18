<?php
declare(strict_types=1);

namespace Bungalows\Domain;

/** Résultat de l'analyse d'une demande : refus éventuels et devis éventuel. */
final class Evaluation
{
    /** @param list<string> $erreurs */
    public function __construct(
        public readonly array $erreurs,
        public readonly ?Devis $devis = null,
    ) {
    }

    /** Vrai si la demande peut être réservée. */
    public function acceptable(): bool
    {
        return $this->erreurs === [] && $this->devis !== null;
    }
}
