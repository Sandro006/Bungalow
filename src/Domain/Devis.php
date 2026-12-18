<?php
declare(strict_types=1);

namespace Bungalows\Domain;

/** Résultat chiffré d'une demande de séjour. */
final class Devis
{
    /**
     * @param array<string, int> $detail prix de chaque nuit, indexé par sa date
     */
    public function __construct(
        public readonly array $detail,
        public readonly int $sousTotal,
        public readonly string $remiseType,
        public readonly int $remisePourcentage,
        public readonly int $remise,
        public readonly int $net,
        public readonly int $taxe,
        public readonly int $total,
        public readonly int $acompte,
        public readonly bool $acompteEntier,
    ) {
    }

    public function nuits(): int
    {
        return count($this->detail);
    }

    /** @return list<array{0: string, 1: int}> paires [nuit, prix] pour la vue */
    public function detailPaires(): array
    {
        $paires = [];
        foreach ($this->detail as $nuit => $prix) {
            $paires[] = [$nuit, $prix];
        }
        return $paires;
    }

    /** @return array<string, mixed> représentation pour une réponse JSON */
    public function versTableau(): array
    {
        return [
            'nuits' => $this->nuits(),
            'detail' => $this->detailPaires(),
            'sous_total' => $this->sousTotal,
            'remise' => [
                'type' => $this->remiseType,
                'pourcentage' => $this->remisePourcentage,
                'montant' => $this->remise,
            ],
            'net' => $this->net,
            'taxe' => $this->taxe,
            'total' => $this->total,
            'acompte' => $this->acompte,
            'acompte_entier' => $this->acompteEntier,
        ];
    }
}
