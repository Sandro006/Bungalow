# Journal de bord individuel

**Nom et prénom :** MASONDAHY Dolph Sandro  
**Numéro étudiant :** ETU4168  
**Binôme avec :** à compléter

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | 18/12 11h34 | 1 | Objet `Demande` et chargement du bungalow | `596474a` | Ylang 2/1 : 3 places pour 2 | Les places se calculent avec `ceil(enfants / 2)` |
| 2 | 18/12 11h38 | 1 | Validation des dates, de la durée et de la capacité (R1, R3, R4) | `c8bbf20` | Date invalide, départ avant arrivée, 31 nuits, 0 adulte, capacité | Une date invalide arrête les autres contrôles |
| 3 | 18/12 11h42 | 1 | Route `POST /devis` et affichage des refus | `3891c03` | Vanille 10 → 13 février, 2/4 : accepté | Première version sans disponibilité |
| 4 | 18/12 11h50 | 1 | Requête SQL de chevauchement des réservations (R2) | `1c22220` | Tableau des 4 cas : 14 → 16 non, 13 → 15 oui, 12 → 16 oui, identiques oui | Bornes strictes `arrivee < depart AND depart > arrivee` |
| 5 | 18/12 11h54 | 1 | Fermetures dans la disponibilité | `61f521f` | Vanille 2 → 4 mars refusé ; 27 février → 1er mars et 8 → 10 mars acceptés | Mêmes bornes que les réservations |
| 6 | 18/12 11h58 | 1 | Possibilité d'ignorer une réservation | `f887d93` | Ylang 10 → 14 janvier, réservation 3 ignorée : 0 conflit | Utile pour modifier un séjour existant |
| 7 | 18/12 12h02 | 1 | Branchement de la disponibilité dans `/devis` | `98a5125` | Ylang 14 → 16 janvier : occupé | Le refus apparaît après les contrôles de validité |
| 8 | 18/12 12h10 | 2 | Coefficients de saison (R5) | `4c04504` | Bornes : 14/15 juillet, 15/16 septembre, 5/6 janvier | Haute 150, moyenne 120, basse 100 |
| 9 | 18/12 12h14 | 2 | Majoration du vendredi et du samedi (R6) | `7c3cd9c` | Vendredi 5 février 2027 : 216 000 Ar | Multipliée avec la saison |
| 10 | 18/12 12h18 | 2 | Prix d'une nuit et détail du séjour | `c5dd452` | 4 → 7 février : 612 000 Ar | Arrondi entier, jamais de `float` |
| 11 | 18/12 12h22 | 2 | Séjour minimal (R7) | `03e34eb` | 24 → 27 décembre refusé ; 20 → 23 décembre accepté | Le 1er janvier compte dans la période de Noël |
| 12 | 18/12 12h30 | 2 | Remise de longue durée (R8) | `a693855` | 7 nuits : 10 % ; 14 nuits : 15 % |   |
| 13 | 18/12 12h34 | 2 | Remise de fidélité (R9) | `53ab5e7` | Faly 8 %, Rakoto 5 %, Faly en haute saison 0 | Départ ≤ date du jour, courriel normalisé |
| 14 | 18/12 12h38 | 2 | Non-cumul des remises (R10) | `9669f8f` | Égalité 10 % / 10 % : longue durée retenue |   |
| 15 | 18/12 12h42 | 2 | Devis : sous-total, remise choisie, net | `cd25484` | Exemples A à H de l'énoncé |   |
| 16 | 18/12 12h46 | 2 | Taxe de séjour (R11) | `9a572ab` | F : 28 000 Ar pour 14 nuits | 2 adultes × 2 000 × 7 nuits |
| 17 | 18/12 12h50 | 2 | Acompte (R12) | `82c0aad` | A à H ; G : net entier car arrivée dans 3 jours | 30 % arrondi au millier supérieur |
| 18 | 18/12 12h58 | 2 | Évaluation complète d'une demande | `b445901` | Séjour minimal et indisponibilité affichés ensemble | Ordre des contrôles de la section 2.4 |
| 19 | 18/12 13h02 | 2 | Affichage du devis et du détail nuit par nuit | `bfe184d` | Devis B en `curl` | Bogue : « Nuits 7 Ar », corrigé en « 7 nuit(s) » |
| 20 | 18/12 13h10 | 3 | Exception de refus métier | `571ac29` | Seconde réservation refusée | Transporte la liste des motifs |
| 21 | 18/12 13h14 | 3 | Réservation dans une transaction verrouillée (R15) | `f964b2f` | Net 612 000, taxe 12 000, versé 184 000 | `BEGIN IMMEDIATE`, `COMMIT`/`ROLLBACK` garantis |
| 22 | 18/12 13h18 | 3 | Route `POST /reserver` | `a0332fe` | Réservation n°11, puis deuxième refusée | L'acompte est enregistré comme versé |
| 23 | 18/12 13h22 | 3 | Script de preuve de concurrence | `262afa1` | Sans verrou : 2 réservations ; avec : 1 | Deux connexions sur le même fichier |
| 24 | 18/12 13h30 | 3 | Barème de pénalité (R13) | `d7dc91b` | 14 j : 0 %, 7 j : 30 %, 5 j : 70 %, 1 j : 100 % |   |
| 25 | 18/12 13h34 | 3 | Doublement des seuils en haute saison (R14) | `1ce34df` | 13 j en haute saison : 70 % | On double les seuils, pas les jours |
| 26 | 18/12 13h38 | 3 | Pénalité, remboursement, reste dû et annulation logique | `f898e22` | Rakoto : 0 / 136 800 / 319 200 | `ANNULEE`, date d'annulation conservée |
| 27 | 18/12 13h42 | 3 | Route `POST /annuler/@id` | `28b9759` | Annulation n°3 le 3 janvier : pénalité 136 800 |   |
| 28 | 18/12 13h50 | Bonus | Recherche de la prochaine arrivée libre | `facd035` | Ylang 3 nuits dès le 10 janvier : 16 janvier | Horizon d'un an |
| 29 | 18/12 13h54 | Bonus | Formulaire de recherche dans la page | `7c24950` | `curl` sur `/prochaine` |   |
| 30 | 18/12 13h58 | Bonus | Déclencheur SQL anti-chevauchement | `3f0f3e4` | Second `INSERT` direct : `CHEVAUCHEMENT` | Défense en profondeur |
| 31 | 18/12 14h06 | Doc | Notes du binôme, vérifications et captures | `34a9492` | `php verifications.php` : 96 essais, 0 échec |   |
| 32 | 18/12 14h18 | Refactor | Objets métier déplacés dans `Domain` | `2c7a99f` | 96 essais après déplacement | Un espace de noms par couche |
| 33 | 18/12 14h22 | Refactor | Modèles d'accès aux données (`Models`) | `6545c46` | 96 essais | SQL des réservations regroupé dans un modèle |
| 34 | 18/12 14h26 | Refactor | Services métier dans `Services` | `69e0da2` | 96 essais | Noms `*Service` |
| 35 | 18/12 14h30 | Refactor | Configuration, helpers et middleware JSON | `929eeff` | `php -l` sur tout le projet | `.env` ignoré, `.env.example` fourni |
| 36 | 18/12 14h34 | Refactor | Contrôleurs, routes et point d'entrée MVC | `e5c2f0e` | `/api/devis`, `/api/reservations`, annulation testés avec `curl` | Page HTML conservée dans `app/views` |
| 37 | 18/12 14h38 | Refactor | Styles extraits dans `public/assets/css` | `fae76c7` | Page HTML + CSS : HTTP 200 | |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| --- | --- | --- | --- |
| 1 | `1c22220` | Auto-relecture : les fermetures doivent utiliser les mêmes bornes que les réservations | `61f521f` |
| 2 | `bfe184d` | Auto-relecture de l'affichage : le nombre de nuits n'est pas un montant | `bfe184d` |
| 3 | `1ce34df` | Auto-relecture : vérifier que 13 jours en haute saison donnent 70 % et non 30 % | `28b9759` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
| --- | --- | --- |
| 1 | `niveau-1` | `6f1da2e` |
| 2 | `niveau-2` | `eb6678a` |
| 3 | `niveau-3` | `f916732` |