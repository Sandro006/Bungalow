# Journal d'usage de l'IA individuel

**Nom et prénom :** MASONDAHY Dolph Sandro  
**Numéro étudiant :** ETU4168  
**Binôme avec :** à compléter

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | 11h30 | SubQ Savant 1.4 Free (OpenCode) | Découper le TP en niveaux et en branches Git | Gardée | Plan réutilisé tel quel : un niveau à la fois, une branche par fonctionnalité | 3 niveaux et 3 étiquettes prévus | `596474a` |
| 2 | 11h50 | SubQ Savant 1.4 Free (OpenCode) | Écrire la requête SQL de chevauchement de deux séjours | Modifiée | Bornes strictes `arrivee < depart AND depart > arrivee` au lieu de `<=` | Tableau des 4 cas de l'énoncé : 4 sur 4 | `1c22220` |
| 3 | 12h18 | SubQ Savant 1.4 Free (OpenCode) | Calculer le prix des nuits et les remises | Modifiée | Calculs en entiers et arrondi 0,5 vers le haut, sans `float` | Exemples A à H : prix, sous-total, remise, net | `c5dd452` |
| 4 | 13h34 | SubQ Savant 1.4 Free (OpenCode) | Barème d'annulation en haute saison | Modifiée | L'IA doublait les jours avant l'arrivée ; on double les seuils (13 jours → 70 %, pas 30 %) | Table de décision et cas de l'énoncé | `1ce34df` |
| 5 | 13h22 | SubQ Savant 1.4 Free (OpenCode) | Écrire un script qui prouve la double réservation | Gardée | Deux connexions SQLite, `busy_timeout = 0` pour voir le verrou | `php concurrence.php` : 2 puis 1 réservation | `262afa1` |
| 6 | 14h06 | SubQ Savant 1.4 Free (OpenCode) | Rédiger les notes et les journaux | Modifiée | Relecture et adaptation au dépôt d'un seul étudiant (ETU4168) | `php verifications.php` : 96 essais, 0 échec | `34a9492` |
| 7 | 14h18 | SubQ Savant 1.4 Free (OpenCode) | Restructurer en MVC et exposer une API JSON | Modifiée | Couches Models/Services/Controllers/Routes ajoutées, page HTML conservée dans `app/views` | `php verifications.php` : 96 essais ; `curl` sur `/api/devis`, `/api/reservations`, `/api/reservations/11/annulation` | `e5c2f0e` |

## Bilan personnel (trois à cinq lignes)

1.  Un cas où l'IA s'est trompée, et comment vous l'avez repéré : en haute saison, elle a d'abord doublé les jours avant l'arrivée (13 jours → 26 → 30 %) alors que le tableau double les seuils (13 jours → 70 %). Repéré en comparant les quatre cas de l'énoncé.
2.  Une chose comprise grâce à elle : `BEGIN IMMEDIATE` prend le verrou d'écriture dès le début de la transaction, ce qui rend le contrôle de disponibilité et l'insertion atomiques.
3.  Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R14, seule la nuit d'arrivée décide de la haute saison pour l'annulation ; les seuils de jours sont alors doublés.

## Déclaration

*   Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
*   Je peux expliquer l'ensemble du code livré. _(à valider en séance après relecture)_