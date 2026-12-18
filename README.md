# Bungalows de Nosy Be

Simulateur de réservation en **Flight PHP** + **SQLite**, avec une page HTML et une **API JSON**.
Le sujet du TP est dans `tp-etudiant.md` ; les notes du binôme dans `NOTES.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # page : http://localhost:8000
```

La base `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

## API JSON

| Méthode | Route | Rôle |
|---|---|---|
| GET | `/api/bungalows` | Liste des bungalows |
| GET | `/api/bungalows/prochaine-arrivee?id_bungalow=1&nuits=3&debut=2027-01-10` | Bonus A |
| POST | `/api/devis` | Contrôles, séjour minimal, disponibilité, devis |
| GET | `/api/reservations` | Liste des réservations |
| POST | `/api/reservations` | Réserve et enregistre l'acompte versé |
| POST | `/api/reservations/@id/annulation` | Annule (suppression logique) |

Les champs attendus sont ceux du formulaire (`id_bungalow`, `arrivee`, `depart`,
`adultes`, `enfants`, `email`, `nom_client`, `jour`).
Un refus métier répond **422** avec `{"erreurs": ["..."]}` ; le devis est dans
`devis` (`nuits`, `detail`, `sous_total`, `remise`, `net`, `taxe`, `total`, `acompte`).

## Structure

```text
app/views/          pages HTML
public/index.php    point d'entrée
public/assets/      css, js, images
src/Controllers/    Home (HTML) et API JSON
src/Models/         accès aux données
src/Services/       règles métier
src/Domain/         objets et règles élémentaires
src/Middleware/     réponses JSON
src/Routes/         web.php, api.php
src/Config/         configuration app et base
src/Helpers/        réponse et lecture des champs
storage/            logs et uploads
```

## Vérifications

```bash
php verifications.php    # 96 essais
php concurrence.php      # preuve du verrou BEGIN IMMEDIATE
```

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme.
Le dossier `journal/` y est envoyé avec le code, un journal par personne :
poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`).
La marche à suivre est dans `tp-etudiant.md`, section 1.3.
