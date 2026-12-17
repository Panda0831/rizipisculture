# Suivi du projet — Rizipisciculture

> État vérifié le 17/12/2026 à partir du code, des routes et des suites automatisées.
> Backlog fonctionnel de référence : [`../BACKLOG.md`](../BACKLOG.md). Les cases cochées
> correspondent à une fonctionnalité repérée dans le dépôt ; les validations exécutées
> pendant cette revue sont indiquées séparément.

## État actuel

- Avancement du suivi : **60/63 tâches cochées (95,2 %)** ; les trois tâches du bloc rôles
  sont terminées et testées. Les services Python, Sanctum pour clients externes et le volet riz
  restent à confirmer ou à arbitrer.
- Backend Laravel avec 14 modèles Eloquent (dont journal de stock et dépenses de cycle) et 12 ressources métier.
- API de session protégée par le middleware `web` + `auth`, utilisée en même origine par Angular.
- CRUD API et écrans Angular génériques pour les 12 ressources ; écrans dédiés aux exploitations.
- Rôles Responsable / Agent / Administrateur côté serveur, administration des comptes par API,
  affectation des agents à une exploitation et restrictions d'écriture/lecture financière testées.
- Contrôle d'accès aux données appliqué par les contrôleurs API ; les tests couvrent lecture,
  création, modification et suppression inter-utilisateurs sur les ressources concernées.
- Gestion transactionnelle du stock d'aliment et recalcul de l'effectif des cycles.
- Docker Compose décrit le backend, le frontend et le worker de notifications.
- Dernière suite PHPUnit exécutée : 84 tests réussis (635 assertions), avec couverture des rôles, du stock, de la marge,
  du dashboard, du carnet sanitaire, de la recherche et des alertes d'eau.

## Socle et lancement

- [x] Modèles et migrations des 14 modèles / 12 ressources métier ; factories pour les modèles
  métier générés aléatoirement.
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
- [x] Ajouter des Form Requests pour les douze ressources, les filtres de cycles et la fermeture
  d'un cycle ; les règles de validation de champs ne sont plus définies dans les contrôleurs API.
- [x] Définir les rôles et une Policy d'administration des comptes ; limiter les opérations de l'Agent
  à la consultation autorisée et à la création d'événements techniques.
- [x] Vérifier que modification et suppression des données d'un autre utilisateur renvoient
  404 pour les douze ressources métier.
- [x] Tester les mises à jour qui tentent de rattacher des bassins, cycles, aliments, distributions,
  mortalités, prélèvements, traitements, récoltes ou ventes aux références d'un autre utilisateur.
- [x] Ajouter les tests de rôles après l'implémentation des rôles et Policies : comptes, affectation,
  accès d'un Agent à son exploitation, création technique et refus des écritures/finances interdites.
- [x] Choisir l'authentification par session Laravel pour Angular servi sur la même origine ;
  le proxy local et le reverse proxy Docker conservent session et cookie XSRF.
- [ ] Confirmer si le cahier des charges impose Sanctum pour des clients API externes.
- [x] Protéger les référentiels partagés (`Espece` et aliments sans exploitation) contre les
  modifications, suppressions et mouvements de stock non autorisés.
- [x] Brancher les listes Angular génériques sur la pagination API ; navigation par page et
  compte des résultats ajoutés.
- [x] Ajouter la recherche textuelle aux douze listes métier, avec champs explicites par ressource,
  paramètres validés et filtres existants conservés.
- [x] Tester l'isolation et les résultats de recherche, les KPIs du dashboard, les filtres et la
  pagination du carnet sanitaire, ainsi que le seuil d'alerte d'oxygène.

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
- [x] Ajouter les rôles Administrateur / Responsable / Agent exigés par le cahier des charges ;
  l'Administrateur gère les comptes via l'API, le Responsable gère son périmètre et l'Agent est
  affecté à une exploitation avec des droits restreints côté serveur.

## Alimentation et stocks

- [x] CRUD aliments et distributions.
- [x] Décrément, restitution et ajustement du stock à la création, modification et suppression.
- [x] Transactions et verrouillage des lignes d'aliments pendant les mouvements.
- [x] Refus d'une distribution qui rendrait le stock négatif.
- [x] Calcul du montant historisé de chaque distribution.
- [x] Alerte de stock faible affichée dans l'écran Angular des aliments.
- [x] Tests de flux de stock.
- [x] Calculer le FCR apparent : aliment distribué enregistré (kg) divisé par le gain de
  biomasse estimé (biomasse récoltée + mortalités pesées + biomasse finale restante − biomasse
  initiale). Le résultat est réservé aux cycles clôturés ; un poids initial, les poids des
  mortalités et, s'il reste des poissons, le poids final moyen sont requis. Il ne s'agit pas
  d'un FCR matière sèche : l'application ne distingue pas l'humidité de l'aliment.
- [x] Ajouter un journal append-only des entrées, sorties, restitutions, ajustements et
  suppressions d'aliments, exposé en lecture avec contrôle de propriétaire.

## Eau et suivi sanitaire

- [x] CRUD des prélèvements d'eau et traitements.
- [x] Vérification que le cycle facultatif d'un prélèvement/traitement appartient au bassin.
- [x] Exposer une alerte critique sur chaque prélèvement avec oxygène dissous inférieur à 3 mg/L.
- [x] Ajouter un historique graphique de l'oxygène dissous par bassin et visualiser le seuil
  critique de 3 mg/L.
- [x] Créer un carnet sanitaire paginé qui regroupe prélèvements et traitements avec filtres.
- [ ] Replanifier le volet riz : parcelles, campagnes riz, allocation d'eau et opérations
  d'irrigation, après validation du périmètre universitaire.

## Récoltes, ventes et pilotage

- [x] CRUD des récoltes et ventes.
- [x] Recalcul de l'effectif à partir des mortalités et du nombre de poissons récoltés.
- [x] Calcul du montant total des ventes à partir du prix et de la quantité.
- [x] Enregistrer les dépenses non alimentaires d'un cycle et calculer la marge sur les revenus
  encaissés moins les coûts d'aliment et autres dépenses enregistrées. Le coût par kg récolté
  n'inclut que les coûts saisis ; il reste partiel.
- [x] Calculer le taux de mortalité déclaré par cycle : mortalités cumulées ÷ effectif initial.
- [x] Présenter la chaîne de traçabilité cycle/alevins introduits → récoltes → ventes et factures
  dans la fiche cycle ; l'API de traçabilité conserve le périmètre du propriétaire.
- [x] Ajouter le tableau de bord par propriétaire : exploitations, bassins, cycles et poissons
  actifs, stocks sous le seuil et total des ventes payées.
- [x] Ajouter l'export CSV chronologique d'un cycle et l'impression de sa fiche/rapport en PDF
  depuis le navigateur ; l'historique graphique de l'eau est disponible par bassin.
- [x] Mettre en file d'attente les notifications des relevés d'oxygène critiques, les conserver
  dans l'inbox privée du propriétaire et permettre de les marquer comme lues. Le worker réessaie
  jusqu'à trois fois ; les rappels planifiés et l'envoi email/SMS ne sont pas configurés.
- [x] Mettre en cache une minute les statistiques du tableau de bord par utilisateur et
  invalider ce cache après les mutations API des ressources qui alimentent les indicateurs.

## Données de démo et livrables

- [x] Factories de tous les modèles métier.
- [x] Créer un seeder reproductible : compte de démo, exploitation, bassin, espèce, aliment et
  cycle actif ; les relances n'ajoutent pas de doublons et la production ignore ces données.
- [x] Mettre à jour le README avec les commandes vérifiées, le démarrage Docker, les migrations,
  le seeding, les tests et les comptes de démonstration.
- [x] MCD / MLD et spécification des modèles présents.
- [x] Rédiger un rapport technique structuré de 15 pages, avec architecture, données,
  sécurité, règles métier, tests, déploiement et limites connues.
- [x] Préparer un guide de démonstration des transactions, de l'isolation, des règles métier
  et des tests.

## Ordre conseillé

1. Rôles Administrateur / Responsable / Agent confirmés par le cahier des charges et implémentés côté API.
2. Confirmer si un client API externe doit être pris en charge par Sanctum.
3. Faire arbitrer le volet riz avec l'enseignant avant de concevoir son modèle de données.
4. Compléter les indicateurs zootechniques seulement après validation de leurs définitions métier.

## Notes de vérification

- Dernière exécution de `php artisan test --compact` : 84 tests réussis, 635 assertions.
- `npm run build` dans `frontend/` : compilation réussie après les ajouts recherche, alertes,
  graphique, carnet et tableau de bord.
- `php artisan route:list --path=api` : 75 routes déclarées après ajout de l'administration des comptes.
- Revue d'accès : tests ajoutés pour espèces partagées/privées, aliments communs et étrangers,
  références d'espèces inter-utilisateurs et mouvements sur des distributions historiques.
- Isolation lecture/modification/suppression : tests couvrent désormais les douze ressources ;
  les données étrangères restent présentes après les requêtes interdites.
- Références liées : tests d'update couvrent les références d'un autre compte pour les ressources
  métier concernées ; les enregistrements gardent leurs références initiales.
- Installation/lancement : commande `composer setup` validée structurellement, build Angular
  et démarrage du serveur Angular avec le proxy configuré vérifiés.
- Cycle d'élevage : tests couvrent dates futures, immutabilité des données initiales, statut
  serveur et fermeture qui préserve l'effectif calculé.
- Données de démonstration : relance du seeder testée deux fois sans duplication ; Pint et suite
  PHP réussis.
- Tests d'intégration : les endpoints dashboard et carnet sanitaire exécutent leurs requêtes SQL
  sur SQLite et leurs filtres restent limités au propriétaire connecté.
- Production Docker : configuration Compose locale et overlay production validés ; le fichier
  production refuse les valeurs manquantes, l'entrypoint passe `sh -n`, et le contexte Docker
  exclut les fichiers `.env` privés.
- FCR : tests API couvrent le calcul complet, les poids manquants et l'isolation du cycle.
- Dashboard : test API vérifie l'invalidation après création d'une exploitation ; cache isolé par
  utilisateur, durée de vie d'une minute.
- Qualité PHP : Pint passe après les dernières modifications.
- Documentation : rapport technique et scénario de démonstration ajoutés.
- Notifications : test avec connexion de queue `database`, traitement d'un job, lecture privée,
  statut lu et refus d'accès inter-utilisateurs.
- Cycle/événements : tests vérifient que mortalités, distributions, prélèvements, traitements,
  récoltes et ventes ne sont pas datés dans le futur ou hors des limites du cycle ; une vente ne
  précède pas sa récolte.
- Créations liées : tests vérifient que les douze ressources ne peuvent pas être créées avec des
  références appartenant à un autre utilisateur.
