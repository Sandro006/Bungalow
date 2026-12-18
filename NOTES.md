# Notes du binôme

**Binôme :** MASONDAHY Dolph Sandro (ETU4168) et second membre non renseigné
**Groupe / classe :** à compléter

> Le dépôt fourni ne contient qu'un journal (ETU4168). Les deux parties du TP
> décrites dans l'énoncé ont été implémentées et relues dans ce dépôt.

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R15) |

Répartition prévue par l'énoncé. Le second membre n'étant pas renseigné dans le
dépôt, chaque partie a été relue par la même personne avant de passer au niveau
suivant (voir les relectures dans le journal).

## Architecture choisie

| Classe | Rôle |
|---|---|
| `src/Demande.php` | Objet de la saisie : nuits, places occupées, champs à réafficher. Aucune règle métier. |
| `src/Bungalow.php` | Chargement d'un bungalow par son numéro (capacité, prix de base). |
| `src/Validation.php` | R1, R3, R4 : vraies dates, passé, ordre, 30 nuits, adulte, capacité. |
| `src/Disponibilite.php` | R2 en SQL : réservations `CONFIRMEE`, fermetures, exclusion d'une réservation ; bonus A. |
| `src/Saison.php` | Coefficients de saison et de week-end d'une nuit (R5, R6). |
| `src/Arrondi.php` | Arrondis en entiers (0,5 vers le haut, millier supérieur), sans `float`. |
| `src/Tarification.php` | Prix des nuits, séjour minimal, remises, taxe, acompte (R5 à R12). |
| `src/Devis.php` | Résultat chiffré : détail, sous-total, remise, net, taxe, total, acompte. |
| `src/Evaluation.php` | Résultat d'analyse : liste des refus et devis éventuel. |
| `src/Sejour.php` | Ordre des contrôles : validité, puis minimum et disponibilité, puis devis. |
| `src/RefusException.php` | Refus métier transportant plusieurs messages. |
| `src/Reservation.php` | R15 : `BEGIN IMMEDIATE`, re-contrôle, insertion, `COMMIT`/`ROLLBACK`. |
| `src/Annulation.php` | R13, R14 : barème, pénalité, remboursement, suppression logique. |
| `public/index.php` | Routes courtes : la logique reste dans `src/`. |
| `concurrence.php` | Preuve de la double réservation sans verrou, puis du verrou. |
| `verifications.php` | 96 essais : jeux d'essai du TP et cas limites. |
| `bonus-declencheur.sql` | Bonus B : déclencheur `CHEVAUCHEMENT`. |

## Ordre de calcul du devis

```text
nuits → prix de chaque nuit → sous-total
      → remise de durée ? remise de fidélité (sauf haute saison) ? → la plus forte
      → net → taxe → total → acompte
```

## Cas limites repérés

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ le jour J, arrivée le jour J | Pas de chevauchement : le départ n'est pas une nuit | Ylang 16 → 18 janvier : accepté ; Vanille 27 février → 1er mars et 8 → 10 mars : acceptées |
| 2 | R1 | Date qui n'existe pas (`2027-02-30`) | Un seul refus de date, sans les contrôles de capacité | `curl` sur `/devis` : « n'est pas une date valide » |
| 3 | R3 | Enfants : 4 = 2 places, 5 = 3 places | `adultes + ceil(enfants / 2)` | Vanille 2/4 accepté, 2/5 refusé ; Ylang 2/1 refusé |
| 4 | R7 | Nuit du 1er janvier | Elle compte dans la période 24 décembre → 1er janvier | 24 → 27 décembre 2027 : refus (5 nuits) ; 20 → 23 décembre : accepté (3 nuits, haute saison) |
| 5 | R9 | Client fidèle mais séjour en haute saison | Remise de fidélité non applicable | Exemple E : Faly, 5 séjours, remise 0 |
| 6 | R10 | Égalité de pourcentage | La longue durée l'emporte | `choisirRemise(10, 10)` → longue durée |
| 7 | R12 | Arrivée dans moins de 7 jours | Acompte = net entier | Exemple G : 2 340 000 Ar au lieu de 702 000 |
| 8 | R14 | Seule la nuit d'arrivée compte | 14 juillet (moyenne) vs 15 juillet (haute) à 13 jours | 30 % contre 70 % |
| 9 | R13 | Annulation le jour du départ ou après | Refusée : séjour terminé | `Annulation::annuler` : « Le séjour est terminé » |
| 10 | R15 | Deux clients en même temps | `BEGIN IMMEDIATE` sérialise les écrivains | `php concurrence.php` : 2 sans verrou, 1 avec |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 28 ou plus | 0 % | 0 % |
| 14 à 27 | 0 % | 30 % |
| 7 à 13 | 30 % | 70 % |
| 4 à 6 | 70 % | 70 % |
| 2 à 3 | 70 % | 100 % |
| 0 à 1 | 100 % | 100 % |
| Arrivée dépassée | 100 % | 100 % |

La « haute saison » se lit sur la **nuit d'arrivée** uniquement (R14). En cas de
doute, le pourcentage se calcule avec `Annulation::pourcentage($joursAvant, $hauteSaison)`.

## Réponses aux questions

### Question 1

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non : 14 n'est pas après 14 |
| 10 → 14 janvier | 13 → 15 janvier | Oui |
| 10 → 20 janvier | 12 → 13 janvier | Oui |
| 10 → 12 janvier | 10 → 12 janvier | Oui |

Condition unique : `arrivee1 < depart2 ET arrivee2 < depart1`.

Sur une droite, deux segments `[a1, d1)` et `[a2, d2)` se chevauchent si le début
de l'un est avant la fin de l'autre, dans les deux sens. Le jour du départ est
exclu, d'où les comparaisons strictes.

### Question 2

Une arrivée le jour d'un départ doit être acceptée parce que le jour du départ
n'est **pas** une nuit : le bungalow est libre le soir même. Dans la vie réelle,
un client quitte le bungalow le matin (check-out) et le suivant arrive
l'après-midi (check-in) : la nuit à venir n'est occupée par personne.

### Question 3

- Exemple C : la remise de fidélité **existe** (8 %), mais R10 interdit de la
  cumuler avec la remise de longue durée (10 %). La plus forte gagne : 10 %.
- Exemple E : la remise de fidélité est **inexistante** (0 %) car une nuit du
  séjour est de haute saison (R9). Elle ne participe même pas à la comparaison.

« Non cumulable » suppose les deux remises présentes ; « non applicable » signifie
que l'une des deux n'est pas calculable dans ce contexte.

### Question 4

Pour F (Baobab, 14 nuits, 2 adultes), la taxe se compte sur les **7 premières
nuits seulement** : 2 adultes × 2 000 Ar × 7 = 28 000 Ar. Les 7 nuits suivantes
ne sont pas taxées, et les enfants sont exonérés.

### Question 5

Le 14 juillet est en saison moyenne : 13 jours avant l'arrivée tombe dans
« 7 à 13 jours » → 30 %. Le 15 juillet est en haute saison : les seuils sont
doublés, 13 jours tombe dans « 4 à 13 jours » → 70 %. Seule la nuit d'arrivée
décide de la haute saison (R14), pas le reste du séjour.

### Question 6

Une suppression physique (`DELETE`) effacerait l'historique de la réservation :
on perdrait notamment (1) la pénalité et le remboursement calculés, et
(2) la date d'annulation et le statut `ANNULEE` (donc la trace de ce qui s'est
passé pour la gérante et pour le client). La ligne conservée sert aussi de
justificatif comptable. Une suppression logique garde toutes ces informations.

### Question 7

Sans verrou, entre « vérifier » et « insérer », deux clients peuvent lire la même
disponibilité :

```text
A : SELECT conflits → 0
B : SELECT conflits → 0
A : INSERT
B : INSERT
→ deux réservations pour le même bungalow
```

Avec `BEGIN IMMEDIATE`, le verrou d'écriture est pris **au début** de la
transaction :

```text
A : BEGIN IMMEDIATE        (verrou pris)
B : BEGIN IMMEDIATE        (attend ou « database is locked »)
A : SELECT → 0, INSERT, COMMIT
B : BEGIN IMMEDIATE        (verrou obtenu)
B : SELECT → 1 conflit      → refus
```

Les deux étapes « vérifier » et « insérer » forment ainsi une seule section
critique : un seul écrivain à la fois (R15).

## Bonus A

`Disponibilite::prochaineArrivee($db, $idBungalow, $nuits, $debut)` avance jour
après jour (horizon d'un an) et retourne la première arrivée dont toutes les
nuits sont libres, ou `null`. Exemple : Ylang, 3 nuits, à partir du 10 janvier
2027 → 16 janvier, car Rakoto occupe jusqu'au 14 et Rasoa du 14 au 16.

## Bonus B

`bonus-declencheur.sql` refuse un `INSERT` (ou une modification) de réservation
`CONFIRMEE` qui chevaucherait une autre réservation `CONFIRMEE` du même
bungalow, même hors de l'application. Démonstration avec deux `INSERT` directs :
le premier passe, le second est refusé avec `CHEVAUCHEMENT`.

Le déclencheur rend-il `BEGIN IMMEDIATE` inutile ? Non : il protège
l'invariant de chevauchement au niveau de la base, mais il ne remplace pas la
section critique de l'application (contrôle, calcul du devis, insertion) et il
ne gère pas les fermetures. `BEGIN IMMEDIATE` évite en plus les erreurs de
verrou au milieu d'une transaction. Les deux se complètent (défense en profondeur).

## Bogue le plus instructif

1. **Symptôme :** la page affichait « Nuits 7 Ar » au lieu de « 7 nuit(s) ».
2. **Cause :** la vue formate tout entier comme un montant ; le nombre de nuits était passé en entier.
3. **Correction :** passer une chaîne « 7 nuit(s) » depuis `resultatDevis`.
4. **Leçon :** un `int` PHP ne dit pas son unité métier ; l'affichage doit être explicite.
5. **Vérification :** `curl` sur `/devis`, exemple B : sous-total 1 332 000 Ar, 7 nuits.

## Vérifications

```bash
php verifications.php    # 96 essais, 0 échec
php concurrence.php      # double réservation sans verrou, puis refus avec verrou
```
