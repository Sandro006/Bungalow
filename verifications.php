<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Models\Bungalow;
use Bungalows\Domain\Demande;
use Bungalows\Domain\RefusException;
use Bungalows\Domain\Validation;
use Bungalows\Services\DisponibiliteService;
use Bungalows\Services\AnnulationService;
use Bungalows\Services\ReservationService;
use Bungalows\Services\TarificationService;

$echecs = 0;
$essais = 0;

function verifier(string $libelle, mixed $attendu, mixed $obtenu): void
{
    global $echecs, $essais;
    $essais++;
    if ($attendu === $obtenu) {
        echo "OK   $libelle\n";
    } else {
        $echecs++;
        echo "ECHEC $libelle : attendu " . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true) . "\n";
    }
}

function baseDemo(): PDO
{
    $db = Base::enMemoire();
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $db;
}

/** @param array<string, mixed> $champs */
function demande(array $champs = []): Demande
{
    return Demande::depuis($champs + [
        'id_bungalow' => 2,
        'nom_client' => 'Client Essai',
        'email' => 'inconnu@exemple.mg',
        'arrivee' => '2027-02-08',
        'depart' => '2027-02-15',
        'adultes' => 2,
        'enfants' => 0,
    ], (string) ($champs['jour'] ?? '2026-12-18'));
}

// ---------- Niveau 1 : validation et disponibilité ----------

$db = baseDemo();
$cas = [
    ['Ylang 10 -> 13 fev 2027, 2/1', ['id_bungalow' => 1, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13', 'adultes' => 2, 'enfants' => 1], true],
    ['Vanille 10 -> 13 fev 2027, 2/4', ['id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13', 'adultes' => 2, 'enfants' => 4], false],
    ['Vanille 10 -> 13 fev 2027, 2/5', ['id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13', 'adultes' => 2, 'enfants' => 5], true],
    ['Vanille 10 -> 13 fev 2027, 0/1', ['id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13', 'adultes' => 0, 'enfants' => 1], true],
    ['Vanille 30 fevrier -> 4 mars 2027', ['id_bungalow' => 2, 'arrivee' => '2027-02-30', 'depart' => '2027-03-04'], true],
    ['Vanille 10 -> 10 fev 2027', ['id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-10'], true],
    ['Vanille 10 fev -> 13 mars 2027', ['id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-03-13'], true],
    ['Ylang 10 -> 12 dec 2026 (passe)', ['id_bungalow' => 1, 'arrivee' => '2026-12-10', 'depart' => '2026-12-12'], true],
];
foreach ($cas as [$libelle, $champs, $doitEchouer]) {
    $d = demande($champs);
    $b = Bungalow::trouver($db, $d->idBungalow);
    $erreurs = Validation::controler($d, $b);
    verifier($libelle, $doitEchouer, $erreurs !== []);
}

$occupations = [
    ['Ylang 14 -> 16 janv 2027', ['id_bungalow' => 1, 'arrivee' => '2027-01-14', 'depart' => '2027-01-16'], true],
    ['Ylang 13 -> 15 janv 2027', ['id_bungalow' => 1, 'arrivee' => '2027-01-13', 'depart' => '2027-01-15'], true],
    ['Ylang 12 -> 16 janv 2027', ['id_bungalow' => 1, 'arrivee' => '2027-01-12', 'depart' => '2027-01-16'], true],
    ['Ylang 16 -> 18 janv 2027 (arrivee le jour du depart)', ['id_bungalow' => 1, 'arrivee' => '2027-01-16', 'depart' => '2027-01-18'], false],
    ['Vanille 2 -> 4 mars 2027 (fermeture)', ['id_bungalow' => 2, 'arrivee' => '2027-03-02', 'depart' => '2027-03-04'], true],
    ['Vanille 27 fev -> 1 mars 2027 (depart le jour de la fermeture)', ['id_bungalow' => 2, 'arrivee' => '2027-02-27', 'depart' => '2027-03-01'], false],
    ['Vanille 8 -> 10 mars 2027 (reouverture)', ['id_bungalow' => 2, 'arrivee' => '2027-03-08', 'depart' => '2027-03-10'], false],
];
foreach ($occupations as [$libelle, $champs, $occupe]) {
    $d = demande($champs);
    verifier($libelle, $occupe, DisponibiliteService::occupe($db, $d->idBungalow, $d->arrivee, $d->depart));
}

// ---------- Niveau 2 : tarification ----------

$vanille = new TarificationService(180000);
$baobab = new TarificationService(250000);

verifier('prix nuit jeudi 4 fev 2027', 180000, $vanille->prixNuit('2027-02-04'));
verifier('prix nuit vendredi 5 fev 2027', 216000, $vanille->prixNuit('2027-02-05'));
verifier('prix nuit vendredi 16 juil 2027', 324000, $vanille->prixNuit('2027-07-16'));

$devis = $vanille->devis($db, demande(['arrivee' => '2027-02-04', 'depart' => '2027-02-07']));
verifier('A nuits', 3, $devis->nuits());
verifier('A sous-total', 612000, $devis->sousTotal);
verifier('A remise', 0, $devis->remise);
verifier('A net', 612000, $devis->net);

$devis = $vanille->devis($db, demande(['arrivee' => '2027-02-08', 'depart' => '2027-02-15']));
verifier('B sous-total', 1332000, $devis->sousTotal);
verifier('B remise 10 %', 133200, $devis->remise);
verifier('B net', 1198800, $devis->net);

$devis = $vanille->devis($db, demande(['arrivee' => '2027-02-08', 'depart' => '2027-02-15', 'email' => 'faly@exemple.mg']));
verifier('C remise longue duree', 133200, $devis->remise);
verifier('C type', 'longue durée', $devis->remiseType);

$devis = $vanille->devis($db, demande(['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'faly@exemple.mg', 'adultes' => 3, 'enfants' => 1]));
verifier('D sous-total', 936000, $devis->sousTotal);
verifier('D remise 8 %', 74880, $devis->remise);
verifier('D net', 861120, $devis->net);

$devis = $vanille->devis($db, demande(['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'rakoto@exemple.mg']));
verifier('D2 remise 5 %', 46800, $devis->remise);
verifier('D2 net', 889200, $devis->net);

$devis = $vanille->devis($db, demande(['arrivee' => '2027-07-13', 'depart' => '2027-07-18', 'email' => 'faly@exemple.mg']));
verifier('E sous-total', 1350000, $devis->sousTotal);
verifier('E remise', 0, $devis->remise);
verifier('E net', 1350000, $devis->net);

$devis = $baobab->devis($db, demande(['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-15']));
verifier('F sous-total', 3700000, $devis->sousTotal);
verifier('F remise 15 %', 555000, $devis->remise);
verifier('F net', 3145000, $devis->net);

$devis = $baobab->devis($db, demande(['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-11', 'jour' => '2027-02-26']));
verifier('G sous-total', 2600000, $devis->sousTotal);
verifier('G remise 10 %', 260000, $devis->remise);
verifier('G net', 2340000, $devis->net);

$devis = $vanille->devis($db, demande(['arrivee' => '2027-12-28', 'depart' => '2028-01-03', 'adultes' => 2, 'enfants' => 2]));
verifier('H sous-total', 1728000, $devis->sousTotal);
verifier('H remise', 0, $devis->remise);
verifier('H net', 1728000, $devis->net);

$casTaxe = [
    ['A', $vanille, ['arrivee' => '2027-02-04', 'depart' => '2027-02-07'], 12000],
    ['B', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-15'], 28000],
    ['D', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'faly@exemple.mg', 'adultes' => 3, 'enfants' => 1], 30000],
    ['D2', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'rakoto@exemple.mg'], 20000],
    ['E', $vanille, ['arrivee' => '2027-07-13', 'depart' => '2027-07-18', 'email' => 'faly@exemple.mg'], 20000],
    ['F', $baobab, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-15'], 28000],
    ['G', $baobab, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-11', 'jour' => '2027-02-26'], 28000],
    ['H', $vanille, ['arrivee' => '2027-12-28', 'depart' => '2028-01-03', 'adultes' => 2, 'enfants' => 2], 24000],
];
foreach ($casTaxe as [$nom, $tarif, $champs, $attendu]) {
    verifier("taxe $nom", $attendu, $tarif->devis($db, demande($champs))->taxe);
}

$casAcompte = [
    ['A', $vanille, ['arrivee' => '2027-02-04', 'depart' => '2027-02-07'], 184000],
    ['B', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-15'], 360000],
    ['C', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-15', 'email' => 'faly@exemple.mg'], 360000],
    ['D', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'faly@exemple.mg', 'adultes' => 3, 'enfants' => 1], 259000],
    ['D2', $vanille, ['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'rakoto@exemple.mg'], 267000],
    ['E', $vanille, ['arrivee' => '2027-07-13', 'depart' => '2027-07-18', 'email' => 'faly@exemple.mg'], 405000],
    ['F', $baobab, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-15'], 944000],
    ['G', $baobab, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-11', 'jour' => '2027-02-26'], 2340000],
    ['H', $vanille, ['arrivee' => '2027-12-28', 'depart' => '2028-01-03', 'adultes' => 2, 'enfants' => 2], 519000],
];
foreach ($casAcompte as [$nom, $tarif, $champs, $attendu]) {
    verifier("acompte $nom", $attendu, $tarif->devis($db, demande($champs))->acompte);
}

verifier('sejour minimal 24 -> 27 dec 2027', 5, $vanille->sejourMinimal('2027-12-24', '2027-12-27'));
verifier('sejour minimal 14 -> 16 juil 2027', 3, $vanille->sejourMinimal('2027-07-14', '2027-07-16'));
verifier('sejour minimal 20 -> 23 dec 2027', 3, $vanille->sejourMinimal('2027-12-20', '2027-12-23'));

// ---------- Niveau 3 : réservation et annulation ----------

$db = baseDemo();
$d = demande(['id_bungalow' => 2, 'arrivee' => '2027-04-01', 'depart' => '2027-04-04', 'email' => 'client@exemple.mg']);
$premiere = ReservationService::reserver($db, $d);
verifier('reservation : acompte enregistre', 184000, $premiere['devis']->acompte);
$ligne = $db->query('SELECT net, taxe, verse, statut FROM reservation WHERE id = ' . $premiere['id'])->fetch();
verifier('reservation : net en base', 612000, (int) $ligne['net']);
verifier('reservation : taxe en base', 12000, (int) $ligne['taxe']);
verifier('reservation : acompte verse', 184000, (int) $ligne['verse']);
try {
    ReservationService::reserver($db, $d);
    verifier('double reservation refusee', true, false);
} catch (RefusException) {
    verifier('double reservation refusee', true, true);
}
AnnulationService::annuler($db, $premiere['id'], '2027-03-01');
$seconde = ReservationService::reserver($db, $d);
verifier('reservation possible apres annulation', true, $seconde['id'] !== $premiere['id']);

$casAnnulation = [
    ['2026-12-27', 0, 137000, 0],
    ['2027-01-03', 136800, 200, 0],
    ['2027-01-05', 319200, 0, 182200],
];
foreach ($casAnnulation as [$jour, $penalite, $remboursement, $reste]) {
    $db = baseDemo();
    $r = AnnulationService::annuler($db, 3, $jour);
    verifier("annulation $jour penalite", $penalite, $r['penalite']);
    verifier("annulation $jour remboursement", $remboursement, $r['remboursement']);
    verifier("annulation $jour reste du", $reste, $r['resteDu']);
}

$db = baseDemo();
$r = AnnulationService::annuler($db, 3, '2026-12-27');
try {
    AnnulationService::annuler($db, 3, '2026-12-28');
    verifier('annulation deja annulee refusee', true, false);
} catch (RefusException) {
    verifier('annulation deja annulee refusee', true, true);
}
try {
    AnnulationService::annuler($db, 4, '2027-01-16');
    verifier('annulation au depart refusee', true, false);
} catch (RefusException) {
    verifier('annulation au depart refusee', true, true);
}

$db = baseDemo();
$d = demande(['id_bungalow' => 2, 'arrivee' => '2027-08-10', 'depart' => '2027-08-15']);
$ete = ReservationService::reserver($db, $d);
verifier('ete : net', 1458000, $ete['devis']->net);
verifier('ete : taxe', 20000, $ete['devis']->taxe);
verifier('ete : acompte', 438000, $ete['devis']->acompte);

$casHaute = [
    ['2027-07-13', 0, 438000, 0],
    ['2027-07-28', 1020600, 0, 582600],
    ['2027-08-06', 1020600, 0, 582600],
    ['2027-08-07', 1458000, 0, 1020000],
];
foreach ($casHaute as [$jour, $penalite, $remboursement, $reste]) {
    $db = baseDemo();
    $r = ReservationService::reserver($db, demande(['id_bungalow' => 2, 'arrivee' => '2027-08-10', 'depart' => '2027-08-15']));
    $a = AnnulationService::annuler($db, $r['id'], $jour);
    verifier("haute saison $jour penalite", $penalite, $a['penalite']);
    verifier("haute saison $jour remboursement", $remboursement, $a['remboursement']);
    verifier("haute saison $jour reste du", $reste, $a['resteDu']);
}

echo "\n$essais essais, $echecs echec(s)\n";
exit($echecs === 0 ? 0 : 1);
