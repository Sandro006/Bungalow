# Journal de bord individuel

**Nom et prénom :** MASONDAHY Dolph Sandro  
**Numéro étudiant :** ETU004168  
**Binôme avec :** tss

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | 18/12 11h43 | 1 | Objet `Demande` et chargement du bungalow | `6411409` | Ylang 2/1 : 3 places pour 2 | Les places se calculent avec `ceil(enfants / 2)` |
| 2 | 18/12 11h47 | 1 | Validation des dates, de la durée et de la capacité (R1, R3, R4) | `5a73cd7` | Date invalide, départ avant arrivée, 31 nuits, 0 adulte, capacité | Une date invalide arrête les autres contrôles |
| 3 | 18/12 11h50 | 1 | Route `POST /devis` et affichage des refus | `803b84a` | Vanille 10 → 13 février, 2/4 : accepté | Première version sans disponibilité |
| 4 | 18/12 11h58 | 1 | Requête SQL de chevauchement des réservations (R2) | `da9b88f` | Tableau des 4 cas : 14 → 16 non, 13 → 15 oui, 12 → 16 oui, identiques oui | Bornes strictes `arrivee < depart AND depart > arrivee` |
| 5 | 18/12 12h03 | 1 | Fermetures dans la disponibilité | `6ac8a0e` | Vanille 2 → 4 mars refusé ; 27 février → 1er mars et 8 → 10 mars acceptés | Mêmes bornes que les réservations |
| 6 | 18/12 12h08 | 1 | Possibilité d'ignorer une réservation | `93c604e` | Ylang 10 → 14 janvier, réservation 3 ignorée : 0 conflit | Utile pour modifier un séjour existant |
| 7 | 18/12 12h14 | 1 | Branchement de la disponibilité dans `/devis` | `04f77f8` | Ylang 14 → 16 janvier : occupé | Le refus apparaît après les contrôles de validité |
| 8 | 18/12 12h26 | 2 | Coefficients de saison (R5) | `425f0da` | Bornes : 14/15 juillet, 15/16 septembre, 5/6 janvier | Haute 150, moyenne 120, basse 100 |
| 9 | 18/12 12h31 | 2 | Majoration du vendredi et du samedi (R6) | `45afd9e` | Vendredi 5 février 2027 : 216 000 Ar | Multipliée avec la saison |
| 10 | 18/12 12h35 | 2 | Prix d'une nuit et détail du séjour | `b2e5f9f` | 4 → 7 février : 612 000 Ar | Arrondi entier, jamais de `float` |
| 11 | 18/12 12h38 | 2 | Séjour minimal (R7) | `029f8c6` | 24 → 27 décembre refusé ; 20 → 23 décembre accepté | Le 1er janvier compte dans la période de Noël |
| 12 | 18/12 12h48 | 2 | Remise de longue durée (R8) | `aa8cc78` | 7 nuits : 10 % ; 14 nuits : 15 % |   |
| 13 | 18/12 12h52 | 2 | Remise de fidélité (R9) | `5a929b7` | Faly 8 %, Rakoto 5 %, Faly en haute saison 0 | Départ ≤ date du jour, courriel normalisé |
| 14 | 18/12 12h58 | 2 | Non-cumul des remises (R10) | `ced9506` | Égalité 10 % / 10 % : longue durée retenue |   |
| 15 | 18/12 13h01 | 2 | Devis : sous-total, remise choisie, net | `d625cf4` | Exemples A à H de l'énoncé |   |
| 16 | 18/12 13h04 | 2 | Taxe de séjour (R11) | `1e6a323` | F : 28 000 Ar pour 14 nuits | 2 adultes × 2 000 × 7 nuits |
| 17 | 18/12 13h08 | 2 | Acompte (R12) | `587fbfb` | A à H ; G : net entier car arrivée dans 3 jours | 30 % arrondi au millier supérieur |
| 18 | 18/12 13h15 | 2 | Évaluation complète d'une demande | `8f2b682` | Séjour minimal et indisponibilité affichés ensemble | Ordre des contrôles de la section 2.4 |
| 19 | 18/12 13h20 | 2 | Affichage du devis et du détail nuit par nuit | `e4d9708` | Devis B en `curl` | Bogue : « Nuits 7 Ar », corrigé en « 7 nuit(s) » |
| 20 | 18/12 13h54 | 3 | Exception de refus métier | `3e4143e` | Seconde réservation refusée | Transporte la liste des motifs |
| 21 | 18/12 13h58 | 3 | Réservation dans une transaction verrouillée (R15) | `f5e5c1d` | Net 612 000, taxe 12 000, versé 184 000 | `BEGIN IMMEDIATE`, `COMMIT`/`ROLLBACK` garantis |
| 22 | 18/12 14h02 | 3 | Route `POST /reserver` | `368b3ec` | Réservation n°11, puis deuxième refusée | L'acompte est enregistré comme versé |
| 23 | 18/12 14h06 | 3 | Script de preuve de concurrence | `847215d` | Sans verrou : 2 réservations ; avec : 1 | Deux connexions sur le même fichier |
| 24 | 18/12 14h15 | 3 | Barème de pénalité (R13) | `fe032c7` | 14 j : 0 %, 7 j : 30 %, 5 j : 70 %, 1 j : 100 % |   |
| 25 | 18/12 14h20 | 3 | Doublement des seuils en haute saison (R14) | `3235690` | 13 j en haute saison : 70 % | On double les seuils, pas les jours |
| 26 | 18/12 14h24 | 3 | Pénalité, remboursement, reste dû et annulation logique | `31b02f1` | Rakoto : 0 / 136 800 / 319 200 | `ANNULEE`, date d'annulation conservée |
| 27 | 18/12 14h29 | 3 | Route `POST /annuler/@id` | `b6979c2` | Annulation n°3 le 3 janvier : pénalité 136 800 |   |
| 28 | 18/12 14h39 | Bonus | Recherche de la prochaine arrivée libre | `ddffa73` | Ylang 3 nuits dès le 10 janvier : 16 janvier | Horizon d'un an |
| 29 | 18/12 14h42 | Bonus | Formulaire de recherche dans la page | `427f37a` | `curl` sur `/prochaine` |   |
| 30 | 18/12 14h45 | Bonus | Déclencheur SQL anti-chevauchement | `8c94b91` | Second `INSERT` direct : `CHEVAUCHEMENT` | Défense en profondeur |
| 31 | 18/12 14h58 | Doc | Notes du binôme, vérifications et captures | `8e87997` | `php verifications.php` : 96 essais, 0 échec |   |
| 32 | 18/12 15h07 | Refactor | Objets métier déplacés dans `Domain` | `ff9b292` | 96 essais après déplacement | Un espace de noms par couche |
| 33 | 18/12 15h12 | Refactor | Modèles d'accès aux données (`Models`) | `9594cfe` | 96 essais | SQL des réservations regroupé dans un modèle |
| 34 | 18/12 15h15 | Refactor | Services métier dans `Services` | `cd6f74c` | 96 essais | Noms `*Service` |
| 35 | 18/12 15h19 | Refactor | Configuration, helpers et middleware JSON | `a80262f` | `php -l` sur tout le projet | `.env` ignoré, `.env.example` fourni |
| 36 | 18/12 15h23 | Refactor | Contrôleurs, routes et point d'entrée MVC | `97d3d74` | `/api/devis`, `/api/reservations`, annulation testés avec `curl` | Page HTML conservée dans `app/views` |
| 37 | 18/12 15h28 | Refactor | Styles extraits dans `public/assets/css` | `1532f34` | Page HTML + CSS : HTTP 200 |   |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| --- | --- | --- | --- |
| 1 | `da9b88f` | Auto-relecture : les fermetures doivent utiliser les mêmes bornes que les réservations | `6ac8a0e` |
| 2 | `e4d9708` | Auto-relecture de l'affichage : le nombre de nuits n'est pas un montant | `e4d9708` |
| 3 | `3235690` | Auto-relecture : vérifier que 13 jours en haute saison donnent 70 % et non 30 % | `b6979c2` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
| --- | --- | --- |
| 1 | `niveau-1` | `f32a560` |
| 2 | `niveau-2` | `6f57e2d` |
| 3 | `niveau-3` | `05e9b7c` |
