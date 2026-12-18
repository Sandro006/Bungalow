<?php
declare(strict_types=1);

namespace Bungalows\Domain;

/** Refus métier : la demande n'est pas acceptable, avec un ou plusieurs motifs. */
final class RefusException extends \RuntimeException
{
    /** @param list<string> $erreurs */
    public function __construct(public readonly array $erreurs)
    {
        parent::__construct(implode(' ', $erreurs));
    }
}
