<?php
declare(strict_types=1);

namespace Bungalows\Services;

use Bungalows\Domain\Demande;
use Bungalows\Domain\Devis;
use Bungalows\Domain\RefusException;
use Bungalows\Models\Reservation as ReservationModel;
use PDO;
use Throwable;

/** Enregistrement d'une réservation (R15). */
final class ReservationService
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
            $evaluation = SejourService::evaluer($db, $demande);
            if (!$evaluation->acceptable() || $evaluation->devis === null) {
                throw new RefusException($evaluation->erreurs);
            }
            $devis = $evaluation->devis;

            $id = ReservationModel::inserer($db, [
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
