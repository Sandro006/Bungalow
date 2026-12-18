<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Domain\Demande;
use Bungalows\Domain\Devis;
use Bungalows\Domain\RefusException;
use PDO;
use Throwable;

/** Enregistrement d'une réservation (R15). */
final class Reservation
{
    /**
     * Refait tous les contrôles et le devis, puis insère la réservation dans
     * une transaction verrouillée dès le début (BEGIN IMMEDIATE). La
     * transaction est fermée par COMMIT ou ROLLBACK dans tous les cas.
     *
     * @return array{id: int, devis: Devis}
     * @throws RefusException si la demande est refusée ou le bungalow occupé
     */
    public static function reserver(PDO $db, Demande $demande): array
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            $evaluation = Sejour::evaluer($db, $demande);
            if (!$evaluation->acceptable() || $evaluation->devis === null) {
                throw new RefusException($evaluation->erreurs);
            }
            $devis = $evaluation->devis;

            $requete = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $requete->execute([
                'id_bungalow' => $demande->idBungalow,
                'nom_client' => $demande->nomClient,
                'email' => $demande->email,
                'arrivee' => $demande->arrivee,
                'depart' => $demande->depart,
                'adultes' => $demande->adultes,
                'enfants' => $demande->enfants,
                'net' => $devis->net,
                'taxe' => $devis->taxe,
                'verse' => $devis->acompte,
                'cree_le' => $demande->jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            return ['id' => $id, 'devis' => $devis];
        } catch (Throwable $e) {
            try {
                $db->exec('ROLLBACK');
            } catch (Throwable) {
                // La transaction est déjà fermée (par exemple après un COMMIT réussi).
            }
            throw $e;
        }
    }
}
