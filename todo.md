# Backlog & Sprints - Rizipisculture

> État au 17/11/2026 : modèle de données complet (12 modèles Eloquent, 11 tables métier,
> migrations, factories, 37 tests verts). Le volet pisciculture est couvert au niveau
> données ; le volet riz (parcelles, campagnes riz, volume d'eau alloué) reste planifié —
> voir `../BACKLOG.md`.

- [x] Sprint 0 : Initialisation (Terminé)
- [x] Initialisation du projet Laravel 13
- [x] Configuration SQLite
- [x] Installation et scaffolding Laravel Breeze (Blade + auth)
- [x] Mise en place de l'architecture (app/Services, app/Policies, app/Events, app/Listeners, app/Jobs, app/Http/Requests, app/Http/Resources)
- [x] Initialisation Git
- [x] Tests d'authentification, profil et modèles verts (27 tests)
- [x] Structure de base prête pour le développement

## Évolution de la stack (à planifier)

- [x] Créer le frontend Angular séparé (squelette)
- [ ] Faire de Laravel le backend API REST (authentification incluse)
- [ ] Créer les services Python pour le machine learning et la crypto
- [ ] Définir les contrats API entre Angular, Laravel et les services Python
- [x] Dockeriser le backend Laravel et le frontend Angular dans des conteneurs séparés
- [x] Orchestrer le démarrage local du frontend et du backend avec Docker Compose
- [ ] Mettre à jour les scripts d'installation, lancement et déploiement
- [ ] Remplacer progressivement les vues Blade par les écrans Angular

## Sprint 1 : Gestion des exploitations (En cours)

- [x] Modèle `Exploitation` (nom, adresse, superficie, propriétaire, etc.)
- [x] Migration et relation avec `User`
- [x] Factory et tests des relations/cascades du modèle
- [x] CRUD Exploitations Angular connecté à l'API (liste, création, détail, modification, suppression)
- [ ] Politiques d'accès (un utilisateur ne voit que ses exploitations)
- [ ] Form Requests pour validation
- [ ] Vues Blade pour le CRUD
- [ ] Tests feature pour le CRUD exploitations

## Sprint 2 : Gestion des bassins / parcelles aquacoles (En cours)

- [x] Modèle `Bassin` (nom, type, superficie, capacité, exploitation_id)
- [x] Relation Exploitation -> Bassins
- [x] Migration et factory de `Bassin`
- [x] CRUD Bassins par exploitation
- [x] Gestion des types de bassins (étang, vivier, bac, etc.)
- [x] Validation et règles métier
- [x] Tests associés

## Sprint 3 : Espèces et cycles d'élevage (En cours — modèle fait)

- [x] Modèle `Espece` (nom commun, nom scientifique, paramètres optimaux)
- [x] Modèle `CycleElevage` (date début/fin, statut, effectif, bassin_id, espece_id)
- [x] Migrations et factories des deux modèles
- [x] Relations `Bassin.cycleElevages()`, `Bassin.cycleEnCours()`, `Espece.cycleElevages()`
- [x] CRUD Espèces et cycles d'élevage
- [ ] Gestion des cycles d'élevage (ouverture/fermeture)
- [x] Règle métier : au plus un cycle `en_cours` par bassin (index unique partiel en BDD, testé)
- [ ] Validation Form Request de l'unicité du cycle actif (message utilisateur propre)
- [ ] Suivi de l'effectif (depuis mortalités et récoltes)
- [ ] Historique par bassin/exploitation
- [x] Tests

## Sprint 4 : Alimentation et intrants (En cours — modèle fait)

- [x] Modèle `Aliment` avec migration, factory et relation à `Exploitation`
- [x] Modèle `DistributionAliment` avec migration et factory (prix et montant historisés)
- [x] CRUD Aliments et distributions
- [x] Suivi de la consommation par cycle (quantités, coûts et ventilation par aliment)
- [ ] Calculs de taux de conversion alimentaire (FCR)
- [x] Gestion des stocks d'aliments (StockService, transaction, refus du stock négatif)
- [x] Ajustement atomique du stock à la création, modification et suppression d'une distribution
- [x] Verrouillage des aliments pendant les mouvements de stock (`lockForUpdate`)
- [x] Alertes stock faible dans la liste des aliments
- [x] Tests

## Sprint 5 : Qualité de l'eau et suivi sanitaire (En cours — modèle fait)

- [x] Modèle `PrelevementEau` (pH, température, oxygène, ammoniac, nitrites, nitrates, transparence)
- [x] Modèle `Traitement` (interventions sanitaires, rattachées au bassin)
- [x] Migrations et factories des deux modèles
- [x] Saisie des prélèvements et traitements (CRUD)
- [ ] Graphiques de suivi qualité eau
- [ ] Alertes seuils critiques (ex. oxygène < 3 mg/L)
- [ ] Carnet sanitaire
- [x] Tests

## Sprint 6 : Récoltes, ventes et traçabilité (En cours — modèle fait)

- [x] Modèle `Recolte` (date, type, quantité, poids moyen, cycle_elevage_id)
- [x] Modèle `Vente` (client, quantité, prix unitaire, montant, mode de paiement, statut)
- [x] Migrations et factories des deux modèles
- [x] CRUD Récoltes et ventes
- [ ] Calcul de rentabilité par cycle
- [ ] Traçabilité (de l'alevin à la vente)
- [ ] Facturation basique
- [ ] Rapports et tableaux de bord
- [x] Tests

## Sprint 7 : Tableau de bord et rapports (À faire)

- [ ] Dashboard avec KPIs par exploitation
- [ ] Statistiques globales
- [ ] Graphiques (Chart.js ou similaire)
- [ ] Export PDF/CSV
- [ ] Notifications et rappels
- [ ] Optimisations et tests finaux

## Livrables transverses (en continu)

- [x] MCD / MLD à jour (`MCD_MLD.md`) et spécification des modèles (`modele_impl.md`)
- [x] README du projet (installation, lancement, tests, compte de démo)
- [ ] Seeders : jeu de données rizipisculture crédible et reconstructible en 1 commande
- [x] API REST CRUD authentifiée pour les 11 ressources métier, isolation par exploitation
- [x] Tests feature des endpoints (CRUD, authentification, isolation et règles métier)
- [ ] Rapport technique (15–25 p.)

- '
- 9
