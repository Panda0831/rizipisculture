# Rizipisculture — Plateforme de gestion d'exploitation

Application de gestion d'une exploitation rizipisculture (volet aquacole) : bassins,
espèces, cycles d'élevage, alimentation, mortalité, qualité de l'eau, récoltes et ventes.

## Architecture cible

Le projet adopte une architecture séparée :

| Partie | Technologie | Responsabilité |
|---|---|---|
| Frontend | Angular | Interface utilisateur et consommation de l'API |
| Backend | Laravel (PHP) | API REST, authentification, règles métier et accès aux données |
| Machine learning et crypto | Python | Services spécialisés appelés par le backend |
| Conteneurisation | Docker | Conteneurs séparés pour le frontend et le backend |
| Base de données | SQLite actuellement | Stockage des données métier (migration éventuelle à documenter) |

Le dépôt contient encore le scaffolding Laravel Breeze/Blade et Vite, ainsi qu'un
squelette Angular séparé. Les services Python restent à créer. Le frontend Angular et
le backend Laravel sont configurés pour tourner dans des conteneurs Docker séparés.

Projet individuel universitaire mené selon une démarche **Scrum** — backlog et plan
de sprints dans [`../BACKLOG.md`](../BACKLOG.md) et [`todo.md`](todo.md).

## État d'avancement

| Partie | Contenu | État |
|---|---|---|
| Sprint 0 — Initialisation | Laravel 13.38, Breeze (auth), architecture, SQLite, Git | ✅ Terminé |
| Évolution de la stack | Squelette Angular, API Laravel et conteneurs Docker front/back ; services Python à créer | 🚧 En cours |
| Modèle de données | 12 modèles Eloquent, 11 tables métier, migrations, factories, tests | ✅ Terminé |
| CRUD Exploitations / Bassins | Contrôleurs, Form Requests, Policies, vues Blade | 🚧 En cours |
| Espèces & cycles, alimentation, eau, récoltes, ventes | Interfaces utilisateur, règles métier, services | ⬜ À venir |
| Dashboard, API REST, tests de sécurité, rapport | Finitions (Sprint 5 du backlog) | ⬜ À venir |

## Modèle de données

12 modèles Eloquent reliés entre eux (MCD / MLD complets dans [`MCD_MLD.md`](MCD_MLD.md),
spécification dans [`modele_impl.md`](modele_impl.md)) :

| Modèle | Table | Rôle |
|---|---|---|
| `User` | `users` | Compte utilisateur (Breeze), possède des exploitations |
| `Exploitation` | `exploitations` | Exploitation appartenant à un utilisateur |
| `Bassin` | `bassins` | Bassin / étang / vivier d'une exploitation |
| `Espece` | `especes` | Référentiel des espèces (paramètres optimaux pH / température) |
| `CycleElevage` | `cycle_elevages` | Cycle d'élevage (bassin × espèce), statut `en_cours` / `termine` / `annule` |
| `Aliment` | `aliments` | Aliments / intrants avec stock actuel et seuil minimum |
| `DistributionAliment` | `distribution_aliments` | Distribution d'aliment (prix et montant historisés) |
| `Mortalite` | `mortalites` | Déclarations de mortalité par cycle |
| `PrelevementEau` | `prelevement_eaux` | Relevés qualité d'eau (pH, O₂, NH₃, NO₂⁻, NO₃⁻, température…) |
| `Traitement` | `traitements` | Interventions sanitaires par bassin |
| `Recolte` | `recoltes` | Récoltes partielles / totales d'un cycle |
| `Vente` | `ventes` | Ventes issues des récoltes (facturation, mode de paiement) |

Règles métier structurantes :
- au plus **un cycle en cours par bassin** — garanti en base par un index unique partiel (validation Form Request à venir) ;
- conservation de l'**historique des prix** (`distribution_aliments`, `ventes`) ;
- prélèvements et traitements rattachés au **bassin**, avec lien facultatif au cycle.

## Pile technique

| Élément | Choix |
|---|---|
| Frontend cible | Angular |
| Backend/API | Laravel 13.38 (PHP 8.5) |
| Authentification actuelle | Laravel Breeze 2.4 (Blade + Tailwind), à adapter pour l'API |
| Services ML et crypto | Python (à créer) |
| Base de données actuelle | SQLite (`database/database.sqlite`) |
| Tests backend actuels | PHPUnit 12 (`php artisan test`) |

## Installation

Pour le lancement local sans Docker : PHP ≥ 8.3, Composer, Node.js + npm. Python sera
nécessaire quand les services ML et crypto seront ajoutés.

## Démarrage avec Docker

Docker Compose construit et démarre le backend Laravel et le frontend Angular.
Au premier démarrage, le backend génère sa clé si nécessaire et exécute les migrations
SQLite. Les données SQLite sont conservées dans le volume `laravel_data`.

```bash
docker compose up --build
```

Ouvrir `http://localhost:8081` et se connecter avec le compte de démonstration
`test@example.com` / `password`. Pour arrêter les conteneurs : `docker compose down`.
Pour supprimer aussi les données persistées : `docker compose down -v`.

```bash
git clone <dépôt> rizipisculture
cd rizipisculture
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
```

## Lancement

```bash
php artisan dev     # ou : php artisan serve
```

Compte de démonstration créé par le seeder (`php artisan db:seed`) :

| Email | Mot de passe |
|---|---|
| `test@example.com` | `password` |

## Tests

```bash
php artisan test
```

37 tests verts (authentification, profil, modèles et relations, cascades).

## Structure du projet

```
app/Models/                 12 modèles Eloquent (relations, casts)
app/Http/Controllers/       Auth Breeze + Profile (CRUD métier à venir)
database/migrations/        Schéma complet (11 tables métier)
database/factories/         Factories de tous les modèles métier
tests/Feature/              Tests fonctionnels (auth, modèles, relations)
MCD_MLD.md                  Modèle conceptuel et logique de données
modele_impl.md              Spécification des modèles Eloquent
todo.md                     Suivi des sprints
```

## Feuille de route

Prochaines étapes (voir [`../BACKLOG.md`](../BACKLOG.md)) :
1. Mettre en place l'architecture cible : frontend Angular, API Laravel et services Python ;
2. CRUD Exploitations / Bassins avec Form Requests et Policies d'isolation (interface Angular) ;
3. Gestion des espèces et des cycles d'élevage (règle « un seul cycle en cours par bassin ») ;
4. Alimentation : distributions avec transaction, décrément de stock et refus du stock négatif ;
5. Module eau : alertes sur seuils critiques (O₂ < 3 mg/L), historique graphique ;
6. Récoltes, ventes, indicateurs de rentabilité et dashboard.
