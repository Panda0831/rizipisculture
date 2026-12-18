# Rizipisciculture — gestion d'exploitation

Application de gestion aquacole : exploitations, bassins, espèces, cycles d'élevage,
alimentation, mortalités, qualité de l'eau, traitements, récoltes et ventes. Le volet riz
(parcelles et campagnes riz, allocation d'eau) reste à cadrer avec l'enseignant.

## État vérifié

Vérification effectuée le 17/12/2026. Le détail du suivi se trouve dans [`todo.md`](todo.md)
et le backlog produit reformulé en user stories dans [`BACKLOG.md`](BACKLOG.md).

- Laravel fournit une API CRUD authentifiée pour 12 ressources métier ; l'authentification
  utilisée par Angular est la session Laravel avec cookie XSRF.
- Angular comporte des écrans dédiés aux exploitations et des écrans CRUD génériques pour
  les autres ressources.
- Les contrôleurs filtrent les données par propriétaire/exploitation et valident les références liées.
  Les espèces et aliments communs sont en lecture seule ; les données privées restent limitées
  à leur périmètre. Les Form Requests métier portent la validation des douze ressources ; les rôles
  et la Policy d'administration des comptes sont appliqués côté serveur.
- Les transactions de stock, le suivi d'effectif, l'unicité du cycle actif et les montants
  calculés des distributions/ventes sont implémentés.
- Le tableau de bord présente des indicateurs par propriétaire ; les listes proposent une
  recherche paginée, et le carnet sanitaire regroupe les mesures et traitements. Les prélèvements
  affichent une alerte lorsque l'oxygène dissous passe sous 3 mg/L.
- Les mouvements de stock sont historisés avec la quantité et le solde avant/après ; le journal
  est consultable dans l'application et n'expose pas de routes de modification/suppression.
- Chaque fiche de cycle affiche les dépenses alimentaires et autres coûts enregistrés, la marge
  correspondante, le coût enregistré par kg récolté et le taux de mortalité. Les coûts non saisis
  ne sont pas déduits ; le coût par kg reste donc partiel.
- Le FCR apparent d'un cycle clôturé rapporte l'aliment distribué enregistré au gain de biomasse
  estimé (récoltes, mortalités pesées et biomasse restante, moins biomasse initiale). Les poids
  manquants rendent le calcul indisponible ; l'humidité de l'aliment n'est pas mesurée.
- Les prélèvements dont l'oxygène est inférieur à 3 mg/L déclenchent une notification privée en
  file d'attente. Le tableau de bord affiche les alertes récentes et permet de les marquer comme lues.
- La suite compte 84 tests et 635 assertions réussis au 17/12/2026 ; Pint et build Angular passent.
  Les détails des vérifications sont dans [`todo.md`](todo.md).

## Architecture

| Partie | Technologie | État |
|---|---|---|
| Frontend | Angular 22 | CRUD et connexion par session |
| Backend | Laravel 13 / PHP 8.5 | API REST et authentification Breeze |
| Base de données | SQLite | Base configurée ; données conservées en volume Docker |
| Conteneurs | Docker Compose | Frontend, backend et worker de notifications |
| Services spécialisés | Python | Planifiés, pas encore implémentés |

## Démarrage avec Docker

À la racine du dépôt :

```bash
docker compose up --build
```

L'application est exposée sur `http://localhost:8081`. Le conteneur backend prépare la clé
Laravel si elle est absente, puis exécute les migrations et le seeder à chaque démarrage. Le
seeder est idempotent : il crée le compte `test@example.com` avec le mot de passe `password`, une
exploitation, un bassin, une espèce, un aliment et un cycle actif de démonstration sans les
dupliquer. Ce compte et ces données sont réservés à un environnement local ; aucun seeder de
démonstration ne s'exécute en production. Pour arrêter
les services :

```bash
docker compose down
```

Pour supprimer aussi le volume SQLite :

```bash
docker compose down -v
```

Le port Docker est lié à `127.0.0.1` : pour un accès depuis le réseau, place un reverse proxy
TLS sur l'hôte. La base SQLite, les fichiers d'application et la clé Docker locale sont dans le
volume `laravel_data`. `docker compose down` conserve ce volume ; `down -v` le supprime.

### Configuration de production

La configuration de production exige une clé et une URL publique HTTPS. Elle désactive le debug,
active les cookies de session sécurisés, ne crée pas le compte de démo et ne copie aucun fichier
`.env` dans l'image Docker. Préparer un fichier local ignoré par Git et par le contexte de build :

```bash
cp .env.production.example .env.production
php artisan key:generate --show
chmod 600 .env.production
```

Reporter la clé générée comme `APP_KEY` et l'adresse publique comme `APP_URL` dans
`.env.production`. Puis vérifier la configuration et lancer la stack derrière un reverse proxy
TLS qui relaie vers `127.0.0.1:8081` :

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.production.yaml config --quiet
docker compose --env-file .env.production -f compose.yaml -f compose.production.yaml up --build -d
```

La base et les fichiers restent persistants dans le volume Docker nommé. Cette configuration
SQLite vise une instance unique ; les sauvegardes du volume doivent être organisées séparément.
Le conteneur refuse de démarrer en production sans `APP_KEY`, et n'exécute pas le seeder de démo.

## Développement local

Prérequis : PHP 8.3 ou plus récent, Composer, Node.js 24 et npm. Depuis la racine du dépôt,
la commande de préparation installe les dépendances PHP et JavaScript, crée `.env` si absent,
génère la clé uniquement si elle manque, crée la base SQLite si absente, exécute migrations et
seed, puis compile les assets Blade et Angular :

```bash
composer setup
```

Dans un premier terminal, lancer l'API Laravel :

```bash
php artisan serve
```

Dans un second terminal, lancer Angular :

```bash
cd frontend
npm start
```

Ouvrir `http://localhost:4200`. `npm start` utilise `frontend/proxy.conf.json` pour transmettre
`/api`, `/login` et `/logout` à Laravel sur `http://127.0.0.1:8000`, afin que la session et le
cookie XSRF fonctionnent en développement. Le déploiement Docker utilise Nginx pour le même
routage sur `http://localhost:8081`.

Pour traiter les alertes en local, lancer aussi le worker dans un troisième terminal :

```bash
php artisan queue:work --queue=notifications,default --tries=3 --timeout=90
```

Docker lance ce worker dans son propre conteneur.

## API

Les routes métier sont sous `/api` et requièrent une session authentifiée. Les routes utilisent
les middlewares Laravel `web` et `auth`, pas Sanctum. La connexion Angular récupère le cookie
XSRF avant le POST de connexion.

Ressources CRUD : `exploitations`, `bassins`, `especes`, `cycles-elevage`, `aliments`,
`distributions-aliment`, `depenses-cycle`, `mortalites`, `prelevements-eau`, `traitements`,
`recoltes`, `ventes`.

Routes métier complémentaires :

- `GET /api/dashboard`
- `GET /api/carnet-sanitaire`
- `GET /api/mouvements-stock`
- `GET /api/notifications` (notifications de l'utilisateur connecté)
- `POST /api/notifications/{id}/read` (marquer une notification comme lue)
- `GET /api/cycles-elevage/{cycle}/consommation`
- `GET /api/cycles-elevage/{cycle}/finance` (revenus et coûts enregistrés du cycle)
- `GET /api/cycles-elevage/{cycle}/performance` (taux de mortalité déclaré)
- `GET /api/cycles-elevage/{cycle}/fcr` (FCR apparent si les poids nécessaires sont renseignés)
- `GET /api/cycles-elevage/{cycle}/tracabilite` (alevins, récoltes, ventes et factures)
- `GET /api/cycles-elevage/{cycle}/rapport.csv` (rapport d'activité CSV du cycle)
- `POST /api/cycles-elevage/{cycle}/fermer`

## Rôles et comptes

L'API distingue les rôles `administrateur`, `responsable` et `agent`. Un responsable gère ses
exploitations et celles qui lui sont affectées. Un agent doit être affecté à une exploitation ; il
peut consulter les informations opérationnelles et créer des distributions, mortalités, prélèvements
d'eau, traitements et récoltes. Il ne peut ni modifier/supprimer ces enregistrements, ni consulter
les ventes, dépenses ou montants de rentabilité. Les inscriptions publiques reçoivent le rôle Agent
sans exploitation, pour éviter qu'une inscription ne donne des droits de Responsable.

Promouvoir un compte existant au premier démarrage :

```bash
php artisan users:promote-admin adresse@example.com
```

L'Administrateur peut ensuite lister/créer des comptes et modifier leur rôle ou exploitation avec
`GET/POST /api/users` et `PATCH /api/users/{id}`. Ces routes sont protégées par une Policy Laravel ;
les droits métier sont également contrôlés côté serveur.

## Tests et compilation

Depuis la racine :

```bash
php artisan test
```

Pour compiler le frontend :

```bash
cd frontend
npm run build
```

Les dernières exécutions sont consignées dans [`todo.md`](todo.md).

## Documentation du modèle

- [`MCD_MLD.md`](MCD_MLD.md) — modèle conceptuel et logique des données.
- [`modele_impl.md`](modele_impl.md) — spécification des modèles Eloquent.
- [`todo.md`](todo.md) — tâches et état vérifié du dépôt.
- [`BACKLOG.md`](BACKLOG.md) — backlog produit et user stories.
