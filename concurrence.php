<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (niveau 3).
 *
 * (a) Sans verrou, deux connexions vérifient puis insèrent tour à tour : la
 *     double réservation passe.
 * (b) Avec BEGIN IMMEDIATE, la seconde connexion ne peut pas commencer sa
 *     transaction tant que la première l'occupe ; après le COMMIT, elle refait
 *     le contrôle et la réservation est refusée.
 *
 * Lancer : php concurrence.php
 */

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Domain\Demande;
use Bungalows\Services\DisponibiliteService;
use Bungalows\Domain\RefusException;
use Bungalows\Services\ReservationService;

$chemin = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bungalows-concurrence.sqlite';

function connexion(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

function baseNeuve(string $chemin): void
{
    @unlink($chemin);
    $db = connexion($chemin);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
}

function inserer(PDO $db, string $client): void
{
    $db->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
             statut, net, taxe, verse, cree_le)
         VALUES
            (2, :client, 'essai@exemple.mg', '2027-04-10', '2027-04-13', 2, 0,
             'CONFIRMEE', 540000, 12000, 162000, '2026-12-18')"
    )->execute(['client' => $client]);
}

function compter(PDO $db): int
{
    return (int) $db->query(
        "SELECT COUNT(*) FROM reservation
          WHERE id_bungalow = 2 AND arrivee = '2027-04-10' AND statut = 'CONFIRMEE'"
    )->fetchColumn();
}

echo "=== (a) Vérifier puis insérer sans verrou ===\n";
baseNeuve($chemin);
$a = connexion($chemin);
$b = connexion($chemin);

echo 'La connexion A voit ' . DisponibiliteService::conflits($a, 2, '2027-04-10', '2027-04-13') . " conflit(s).\n";
echo 'La connexion B voit ' . DisponibiliteService::conflits($b, 2, '2027-04-10', '2027-04-13') . " conflit(s).\n";

inserer($a, 'Client A');
inserer($b, 'Client B');

echo 'Après les deux insertions : ' . compter($a) . " réservations pour le même séjour.\n";
echo "Conclusion : sans verrou, les deux clients ont obtenu le même bungalow.\n\n";

$a = null;
$b = null;
gc_collect_cycles();

echo "=== (b) Vérifier et insérer avec BEGIN IMMEDIATE ===\n";
baseNeuve($chemin);
$a = connexion($chemin);
$b = connexion($chemin);
$demande = new Demande(2, 'Client B', 'essai@exemple.mg', '2027-04-10', '2027-04-13', 2, 0, '2026-12-18');

$a->exec('BEGIN IMMEDIATE');
echo 'A commence une transaction immédiate et voit ' . DisponibiliteService::conflits($a, 2, '2027-04-10', '2027-04-13') . " conflit(s).\n";

try {
    $b->exec('BEGIN IMMEDIATE');
    echo "ERREUR : B a pu commencer sa transaction en même temps que A.\n";
} catch (PDOException $e) {
    echo 'B est bloquée pendant que A travaille : ' . $e->getMessage() . "\n";
}

inserer($a, 'Client A');
$a->exec('COMMIT');
echo "A termine et valide sa réservation.\n";

try {
    ReservationService::reserver($b, $demande);
    echo "ERREUR : la seconde réservation a été acceptée.\n";
} catch (RefusException $e) {
    echo 'La méthode protégée refuse B : ' . implode(' | ', $e->erreurs) . "\n";
}

echo 'Après coup : ' . compter($a) . " réservation pour ce séjour.\n";
echo "Conclusion : BEGIN IMMEDIATE sérialise les écrivains ; le second contrôle voit la première réservation.\n";
