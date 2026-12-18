<?php
declare(strict_types=1);

namespace Bungalows\Models;

use PDO;

/** Un bungalow et ses caractéristiques de location. */
final class Bungalow
{
    public function __construct(
        public readonly int $id,
        public readonly string $nom,
        public readonly int $capacite,
        public readonly int $prixBase,
    ) {
    }

    /** Retourne le bungalow demandé, ou null si le numéro n'existe pas. */
    public static function trouver(PDO $db, int $id): ?self
    {
        $requete = $db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        if ($ligne === false) {
            return null;
        }
        return new self(
            (int) $ligne['id'],
            (string) $ligne['nom'],
            (int) $ligne['capacite'],
            (int) $ligne['prix_base'],
        );
    }

    /** @return list<array{id: int|string, nom: string, capacite: int|string, prix_base: int|string}> */
    public static function liste(PDO $db): array
    {
        return $db->query('SELECT id, nom, capacite, prix_base FROM bungalow ORDER BY id')->fetchAll();
    }
}
