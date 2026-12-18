<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Domain\Arrondi;
use Bungalows\Domain\Dates;
use Bungalows\Domain\RefusException;
use Bungalows\Domain\Saison;
use PDO;

/** Annulation d'une réservation et calcul de la pénalité (R13, R14). */
final class Annulation
{
    /**
     * Pourcentage de pénalité selon le nombre de jours entre l'annulation et
     * l'arrivée. Plus l'annulation est tardive, plus la pénalité est forte.
     * En haute saison (nuit d'arrivée), les seuils sont doublés (R14).
     */
    public static function pourcentage(int $joursAvant, bool $hauteSaison = false): int
    {
        $seuil0 = $hauteSaison ? 28 : 14;
        $seuil30 = $hauteSaison ? 14 : 7;
        $seuil70 = $hauteSaison ? 4 : 2;

        if ($joursAvant >= $seuil0) {
            return 0;
        }
        if ($joursAvant >= $seuil30) {
            return 30;
        }
        if ($joursAvant >= $seuil70) {
            return 70;
        }
        return 100;
    }

    /**
     * Annule une réservation : suppression logique, pénalité, remboursement et
     * date d'annulation enregistrés.
     *
     * @return array{penalite: int, remboursement: int, resteDu: int, pourcentage: int, joursAvant: int}
     * @throws RefusException réservation inconnue, déjà annulée ou séjour terminé
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            throw new RefusException(["La date d'annulation n'est pas valide."]);
        }

        $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $reservation = $requete->fetch();
        if ($reservation === false) {
            throw new RefusException(['Réservation inconnue.']);
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            throw new RefusException(['Cette réservation est déjà annulée.']);
        }
        if ($jour >= $reservation['depart']) {
            throw new RefusException(['Le séjour est terminé : l\'annulation n\'est plus possible.']);
        }

        $joursAvant = Dates::ecartJours($jour, (string) $reservation['arrivee']);
        $hauteSaison = Saison::estHaute((string) $reservation['arrivee']);
        $pourcentage = self::pourcentage($joursAvant, $hauteSaison);
        $penalite = Arrondi::pourcent((int) $reservation['net'], $pourcentage);
        $verse = (int) $reservation['verse'];
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        $maj = $db->prepare(
            "UPDATE reservation
                SET statut = 'ANNULEE',
                    penalite = :penalite,
                    remboursement = :remboursement,
                    annulee_le = :jour
              WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $maj->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'jour' => $jour,
            'id' => $id,
        ]);
        if ($maj->rowCount() !== 1) {
            throw new RefusException(['Cette réservation vient d\'être annulée.']);
        }

        return [
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'resteDu' => $resteDu,
            'pourcentage' => $pourcentage,
            'joursAvant' => $joursAvant,
        ];
    }
}
