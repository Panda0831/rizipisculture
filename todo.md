# Suivi du projet — Rizipisciculture

> État vérifié le 16/12/2026 à partir du code, des routes et des suites automatisées.
> Backlog fonctionnel de référence : [`../BACKLOG.md`](../BACKLOG.md). Les cases cochées
> correspondent à une fonctionnalité repérée dans le dépôt ; les validations exécutées
> pendant cette revue sont indiquées séparément.

## État actuel

- Backend Laravel avec 12 modèles Eloquent et 11 ressources métier.
- API de session protégée par le middleware `web` + `auth`, utilisée en même origine par Angular.
- CRUD API et écrans Angular génériques pour les 11 ressources ; écrans dédiés aux exploitations.
- Contrôle d'accès aux données appliqué par les contrôleurs API ; les tests couvrent lecture,
  création, modification et suppression inter-utilisateurs sur les ressources concernées.
- Gestion transactionnelle du stock d'aliment et recalcul de l'effectif des cycles.
- Docker Compose décrit deux conteneurs, backend et frontend ; le build complet de la stack reste
  à vérifier.
- Dernière vérification : 60 tests PHPUnit réussis (416 assertions), build Angular réussi et
  57 routes API déclarées.

## Socle et lancement

- [x] Modèles, migrations et factories des 12 modèles / 11 ressources métier.
- [x] Authentification Laravel Breeze ; connexion Angular via session et cookie XSRF.
- [x] Docker Compose backend Laravel + frontend Angular.
- [x] Consolider les scripts d'installation et de lancement : `composer setup` prépare les
  dépendances PHP/JS, `.env`, SQLite, migrations et seed ; Docker suit le même cycle au démarrage.
- [x] Configurer le proxy Angular local vers Laravel pour que session, API et XSRF fonctionnent
  sur `localhost:4200` sans configuration manuelle.
- [x] Ajouter une configuration de production : `APP_KEY` et `APP_URL` requis, debug désactivé,
  cookie de session HTTPS, SQLite/fichiers persistants, permissions restreintes et aucun seeder
  de démonstration en production.
- [ ] Ajouter les services Python annoncés dans l'architecture cible — aucun service Python
  n'est présent actuellement.

## Accès, validation et API

- [x] API CRUD authentifiée pour exploitations, bassins, espèces, cycles, aliments,
  distributions, mortalités, prélèvements d'eau, traitements, récoltes et ventes.
- [x] Isolation des exploitations appliquée par requêtes filtrées et validations des clés liées
  dans les contrôleurs API ; tests couvrent lecture/création et refus des mises à jour ou suppressions
  inter-utilisateurs, ainsi que les références étrangères dans les mises à jour.
- [x] Espèces communes visibles en lecture seule ; chaque utilisateur peut gérer ses espèces privées.
- [x] Aliments communs visibles en lecture seule ; seuls les aliments liés à ses exploitations
  peuvent être modifiés ou utilisés dans une distribution.
- [x] Distributions anciennes liées à un aliment commun ou appartenant à un autre utilisateur
  ne peuvent plus modifier le stock partagé.
- [x] Validation Laravel présente dans les contrôleurs API.
- [x] Ajouter des Form Requests pour les onze ressources, les filtres de cycles et la fermeture
  d'un cycle ; les règles de validation de champs ne sont plus définies dans les contrôleurs API.
- [ ] Définir des Policies / rôles côté Laravel (le répertoire `app/Policies` est vide).
- [x] Vérifier que modification et suppression des données d'un autre utilisateur renvoient
  404 pour les onze ressources métier.
- [x] Tester les mises à jour qui tentent de rattacher des bassins, cycles, aliments, distributions,
  mortalités, prélèvements, traitements, récoltes ou ventes aux références d'un autre utilisateur.
- [ ] Ajouter les tests de rôles après l'implémentation des rôles et Policies.
- [x] Choisir l'authentification par session Laravel pour Angular servi sur la même origine ;
  le proxy local et le reverse proxy Docker conservent session et cookie XSRF.
- [ ] Confirmer si le cahier des charges impose Sanctum pour des clients API externes.
- [x] Protéger les référentiels partagés (`Espece` et aliments sans exploitation) contre les
  modifications, suppressions et mouvements de stock non autorisés.
- [ ] Ajouter pagination/filtrage/recherche cohérents aux listes métier ; seule la pagination
  générique et certains filtres de cycles sont visibles actuellement.

## Exploitations, bassins et cycles

- [x] CRUD Angular et API des exploitations et des bassins.
- [x] CRUD des espèces et des cycles d'élevage.
- [x] Ouverture d'un cycle et fermeture via une route dédiée.
- [x] Un seul cycle actif par bassin, contrôlé en validation et par index unique partiel.
- [x] Calcul de l'effectif courant après déclaration de mortalité et récolte.
- [x] Historique/filtrage des cycles par bassin et exploitation.
- [x] Consolider le cycle de vie : début et fin au plus tard aujourd'hui, paramètres
  initiaux immuables après ouverture, statut géré par le serveur et effectif recalculé/préservé
  à la fermeture. Couverture API et compilation Angular vérifiées.
- [ ] Ajouter la gestion des rôles Administrateur / Responsable / Agent si le cahier des charges
  exige plusieurs rôles.

## Alimentation et stocks

- [x] CRUD aliments et distributions.
- [x] Décrément, restitution et ajustement du stock à la création, modification et suppression.
- [x] Transactions et verrouillage des lignes d'aliments pendant les mouvements.
- [x] Refus d'une distribution qui rendrait le stock négatif.
- [x] Calcul du montant historisé de chaque distribution.
- [x] Alerte de stock faible affichée dans l'écran Angular des aliments.
- [x] Tests de flux de stock.
- [ ] Calculer le taux de conversion alimentaire (FCR) avec une définition métier documentée.
- [ ] Ajouter une traçabilité dédiée des mouvements de stock (aucun registre immuable distinct
  des distributions n'est présent).

## Eau et suivi sanitaire

- [x] CRUD des prélèvements d'eau et traitements.
- [x] Vérification que le cycle facultatif d'un prélèvement/traitement appartient au bassin.
- [ ] Déclencher et exposer des alertes sur les seuils critiques (par ex. O₂ < 3 mg/L).
- [ ] Ajouter un historique graphique des mesures par bassin.
- [ ] Créer un carnet sanitaire consultable.
- [ ] Replanifier le volet riz : parcelles, campagnes riz, allocation d'eau et opérations
  d'irrigation, après validation du périmètre universitaire.

## Récoltes, ventes et pilotage

- [x] CRUD des récoltes et ventes.
- [x] Recalcul de l'effectif à partir des mortalités et du nombre de poissons récoltés.
- [x] Calcul du montant total des ventes à partir du prix et de la quantité.
- [ ] Calculer la rentabilité par cycle avec un `FinanceService` et des règles de coûts explicites.
- [ ] Renforcer la traçabilité de l'alevin à la récolte et à la vente.
- [ ] Ajouter le tableau de bord avec KPIs par exploitation et indicateurs métier.
- [ ] Ajouter les graphiques, exports PDF/CSV et rapports de campagne.
- [ ] Ajouter notifications, rappels et traitements en file d'attente.
- [ ] Ajouter cache et invalidation des statistiques du tableau de bord.

## Données de démo et livrables

- [x] Factories de tous les modèles métier.
- [x] Créer un seeder reproductible : compte de démo, exploitation, bassin, espèce, aliment et
  cycle actif ; les relances n'ajoutent pas de doublons et la production ignore ces données.
- [x] Mettre à jour le README avec les commandes vérifiées, le démarrage Docker, les migrations,
  le seeding, les tests et les comptes de démonstration.
- [x] MCD / MLD et spécification des modèles présents.
- [ ] Rédiger le rapport technique de 15–25 pages.
- [ ] Préparer une démonstration des transactions, de l'isolation, des règles métier et des tests.

## Ordre conseillé

1. Vérifier un démarrage Docker complet sur une base vierge, puis le parcours de connexion.
2. Compléter la pagination et les filtres métier pour les listes.
3. Ajouter les alertes de qualité de l'eau et leurs tests.
4. Définir les rôles/Policies uniquement si le cahier des charges les impose.
5. Ajouter rentabilité et indicateurs après clarification des règles métier.

## Notes de vérification

- Dernière exécution de `php artisan test --compact` : 60 tests réussis, 416 assertions.
- `npm run build` dans `frontend/` : compilation réussie après les règles de cycle.
- `php artisan route:list --path=api` : 57 routes déclarées.
- Le build Docker complet n'a pas été lancé pendant cette vérification.
- Revue d'accès : tests ajoutés pour espèces partagées/privées, aliments communs et étrangers,
  références d'espèces inter-utilisateurs et mouvements sur des distributions historiques.
- Isolation lecture/modification/suppression : tests couvrent désormais les onze ressources ;
  les données étrangères restent présentes après les requêtes interdites.
- Références liées : tests d'update couvrent les références d'un autre compte pour les ressources
  métier concernées ; les enregistrements gardent leurs références initiales.
- Installation/lancement : commande `composer setup` validée structurellement, build Angular
  et démarrage du serveur Angular avec le proxy configuré vérifiés.
- Cycle d'élevage : tests couvrent dates futures, immutabilité des données initiales, statut
  serveur et fermeture qui préserve l'effectif calculé.
- Données de démonstration : relance du seeder testée deux fois sans duplication ; Pint et suite
  PHP réussis.
- Production Docker : configuration Compose locale et overlay production validés ; le fichier
  production refuse les valeurs manquantes, l'entrypoint passe `sh -n`, et le contexte Docker
  exclut les fichiers `.env` privés.
