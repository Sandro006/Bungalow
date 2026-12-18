<?php
declare(strict_types=1);

namespace Bungalows\Domain;

/**
 * Demande de séjour saisie dans le formulaire.
 *
 * Toutes les dates sont des textes « AAAA-MM-JJ ». La date du jour est fournie
 * par le formulaire (simulation) : elle n'est jamais lue au milieu d'un calcul.
 */
final class Demande
{
    public function __construct(
        public readonly int $idBungalow,
        public readonly string $nomClient,
        public readonly string $email,
        public readonly string $arrivee,
        public readonly string $depart,
        public readonly int $adultes,
        public readonly int $enfants,
        public readonly string $jour,
    ) {
    }

    /** @param array<string, mixed> $champs */
    public static function depuis(array $champs, string $jour): self
    {
        return new self(
            (int) ($champs['id_bungalow'] ?? 0),
            trim((string) ($champs['nom_client'] ?? '')),
            trim((string) ($champs['email'] ?? '')),
            (string) ($champs['arrivee'] ?? ''),
            (string) ($champs['depart'] ?? ''),
            (int) ($champs['adultes'] ?? 0),
            (int) ($champs['enfants'] ?? 0),
            $jour,
        );
    }

    /** Nombre de nuits (0 si les dates sont invalides ou mal ordonnées). */
    public function nuits(): int
    {
        if (Dates::lire($this->arrivee) === null || Dates::lire($this->depart) === null) {
            return 0;
        }
        return max(0, Dates::ecartJours($this->arrivee, $this->depart));
    }

    /** Places occupées : un adulte compte pour une place, deux enfants pour une. */
    public function places(): int
    {
        return $this->adultes + intdiv($this->enfants + 1, 2);
    }

    /** @return array<string, int|string> champs du formulaire à réafficher */
    public function champs(): array
    {
        return [
            'id_bungalow' => $this->idBungalow,
            'nom_client' => $this->nomClient,
            'email' => $this->email,
            'arrivee' => $this->arrivee,
            'depart' => $this->depart,
            'adultes' => $this->adultes,
            'enfants' => $this->enfants,
        ];
    }
}
