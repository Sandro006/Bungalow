<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Domain\Arrondi;
use Bungalows\Domain\Dates;
use Bungalows\Domain\Demande;
use Bungalows\Domain\Devis;
use Bungalows\Domain\Saison;
use PDO;

/** Calcul des prix d'un séjour (R5 à R12). */
final class Tarification
{
    public function __construct(private readonly int $prixBase)
    {
    }

    /**
     * Prix d'une nuit : base × saison % × week-end %, divisé par 10 000,
     * arrondi à l'ariary le plus proche.
     */
    public function prixNuit(string $nuit): int
    {
        return Arrondi::quotient(
            $this->prixBase * Saison::coefficient($nuit) * Saison::weekEnd($nuit),
            10_000,
        );
    }

    /**
     * Détail nuit par nuit d'un séjour.
     *
     * @return array<string, int> prix indexé par la date de la nuit
     */
    public function detail(string $arrivee, string $depart): array
    {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[$nuit] = $this->prixNuit($nuit);
        }
        return $detail;
    }

    /**
     * Séjour minimal (R7) : 5 nuits si une nuit tombe du 24 décembre au
     * 1er janvier, sinon 3 nuits si une nuit est de haute saison, sinon 1 nuit.
     */
    public function sejourMinimal(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);
        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5);
            if (($moisJour >= '12-24' && $moisJour <= '12-31') || $moisJour === '01-01') {
                return 5;
            }
        }
        foreach ($nuits as $nuit) {
            if (Saison::estHaute($nuit)) {
                return 3;
            }
        }
        return 1;
    }

    /** Pourcentage de remise de longue durée (R8) : 10 % dès 7 nuits, 15 % dès 14. */
    public function pourcentageLongueDuree(int $nuits): int
    {
        if ($nuits >= 14) {
            return 15;
        }
        return $nuits >= 7 ? 10 : 0;
    }

    /**
     * Pourcentage de remise de fidélité (R9) : 5 % dès 2 séjours terminés,
     * 8 % dès 5. Elle ne s'applique pas si une nuit du séjour est de haute
     * saison. Le courriel identifie le client, majuscules et espaces ignorés.
     */
    public function pourcentageFidelite(PDO $db, string $email, string $jour, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }
        $requete = $db->prepare(
            "SELECT COUNT(*)
               FROM reservation
              WHERE statut = 'CONFIRMEE'
                AND depart <= :jour
                AND lower(trim(email)) = lower(trim(:email))"
        );
        $requete->execute(['jour' => $jour, 'email' => $email]);
        $sejours = (int) $requete->fetchColumn();

        if ($sejours >= 5) {
            return 8;
        }
        return $sejours >= 2 ? 5 : 0;
    }

    /**
     * Choix de la remise (R10) : les remises ne se cumulent pas, la plus forte
     * gagne. À égalité de pourcentage, la longue durée est retenue.
     *
     * @return array{type: string, pourcentage: int}
     */
    public function choisirRemise(int $longueDuree, int $fidelite): array
    {
        if ($longueDuree > 0 && $longueDuree >= $fidelite) {
            return ['type' => 'longue durée', 'pourcentage' => $longueDuree];
        }
        if ($fidelite > 0) {
            return ['type' => 'fidélité', 'pourcentage' => $fidelite];
        }
        return ['type' => 'aucune', 'pourcentage' => 0];
    }

    /** Devis complet d'une demande valide (R5 à R10, puis R11 et R12). */
    public function devis(PDO $db, Demande $demande): Devis
    {
        $detail = $this->detail($demande->arrivee, $demande->depart);
        $nuits = count($detail);
        $sousTotal = array_sum($detail);

        $hauteSaison = false;
        foreach (array_keys($detail) as $nuit) {
            if (Saison::estHaute($nuit)) {
                $hauteSaison = true;
                break;
            }
        }

        $remise = $this->choisirRemise(
            $this->pourcentageLongueDuree($nuits),
            $this->pourcentageFidelite($db, $demande->email, $demande->jour, $hauteSaison),
        );
        $montantRemise = Arrondi::pourcent($sousTotal, $remise['pourcentage']);
        $net = $sousTotal - $montantRemise;
        $taxe = 2000 * $demande->adultes * min($nuits, 7);
        $acompteEntier = Dates::ecartJours($demande->jour, $demande->arrivee) < 7;
        $acompte = $acompteEntier
            ? $net
            : min($net, Arrondi::millierSuperieur(Arrondi::pourcent($net, 30)));

        return new Devis(
            $detail,
            $sousTotal,
            $remise['type'],
            $remise['pourcentage'],
            $montantRemise,
            $net,
            $taxe,
            $net + $taxe,
            $acompte,
            $acompteEntier,
        );
    }
}
