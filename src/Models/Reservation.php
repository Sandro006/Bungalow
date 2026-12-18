<?php
declare(strict_types=1);

namespace Bungalows\Models;

use PDO;

/** Accès aux réservations en base. */
final class Reservation
{
    /**
     * Nombre de séjours confirmés qui partagent au moins une nuit avec la période.
     *
     * Deux périodes [a1, d1) et [a2, d2) se chevauchent si a1 < d2 ET a2 < d1 :
     * le jour du départ n'est pas une nuit, une arrivée le jour d'un départ passe.
     * $ignorer écarte une réservation précise (modification d'un séjour existant).
     */
    public static function compterConflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorer = null,
    ): int {
        $parametres = [
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];
        $sql = "SELECT COUNT(*)
                  FROM reservation
                 WHERE id_bungalow = :bungalow
                   AND statut = 'CONFIRMEE'
                   AND arrivee < :depart
                   AND depart  > :arrivee";
        if ($ignorer !== null) {
            $sql .= ' AND id <> :ignorer';
            $parametres['ignorer'] = $ignorer;
        }
        $requete = $db->prepare($sql);
        $requete->execute($parametres);
        return (int) $requete->fetchColumn();
    }

    /**
     * Nombre de séjours terminés du client : réservations CONFIRMEE dont le
     * départ est à la date du jour ou avant. Le courriel est normalisé.
     */
    public static function compterTermines(PDO $db, string $email, string $jour): int
    {
        $requete = $db->prepare(
            "SELECT COUNT(*)
               FROM reservation
              WHERE statut = 'CONFIRMEE'
                AND depart <= :jour
                AND lower(trim(email)) = lower(trim(:email))"
        );
        $requete->execute(['jour' => $jour, 'email' => $email]);
        return (int) $requete->fetchColumn();
    }

    /** @return array<string, mixed>|null */
    public static function trouver(PDO $db, int $id): ?array
    {
        $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne === false ? null : $ligne;
    }

    /** @return list<array<string, mixed>> réservations avec le nom du bungalow */
    public static function liste(PDO $db): array
    {
        return $db->query(
            'SELECT r.*, b.nom AS bungalow
               FROM reservation r
               JOIN bungalow b ON b.id = r.id_bungalow
              ORDER BY r.arrivee, r.id'
        )->fetchAll();
    }

    /**
     * @param array{id_bungalow: int, nom_client: string, email: string, arrivee: string, depart: string, adultes: int, enfants: int, net: int, taxe: int, verse: int, cree_le: string} $donnees
     */
    public static function inserer(PDO $db, array $donnees): int
    {
        $requete = $db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
             VALUES
                (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                 'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
        );
        $requete->execute($donnees);
        return (int) $db->lastInsertId();
    }

    /** Suppression logique. Retourne false si la réservation n'était plus confirmée. */
    public static function annuler(PDO $db, int $id, int $penalite, int $remboursement, string $jour): bool
    {
        $requete = $db->prepare(
            "UPDATE reservation
                SET statut = 'ANNULEE',
                    penalite = :penalite,
                    remboursement = :remboursement,
                    annulee_le = :jour
              WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $requete->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'jour' => $jour,
            'id' => $id,
        ]);
        return $requete->rowCount() === 1;
    }
}
