# Scénario de démonstration

Ce parcours montre l’isolation des données, les règles de cycle, l’atomicité du stock, les alertes, les indicateurs, les rôles et les tests. Utiliser un environnement local avec le compte de démo. Les identifiants de démo sont réservés au développement.

## Parcours conseillé pour une présentation de 10 minutes

1. **Ouvrir l’application** : montrer le tableau de bord et l’exploitation de démonstration.
2. **Suivre un cycle** : ouvrir la fiche d’un cycle, montrer l’effectif et le taux de mortalité,
   puis la traçabilité des récoltes et des ventes.
3. **Montrer une règle métier** : enregistrer une distribution d’aliment et vérifier le stock,
   ou ouvrir le journal append-only des mouvements.
4. **Montrer une alerte utile** : afficher un prélèvement sous 3 mg/L d’oxygène et le carnet sanitaire.
5. **Conclure par la sécurité** : montrer les tests d’isolation inter-comptes et les tests des rôles.

Éviter de créer des données pendant la présentation si le temps est court ; le compte de démo contient
déjà un cycle actif, un bassin, une espèce et un stock d’aliment. Le compte `test@example.com` et son
mot de passe `password` ne doivent être utilisés que localement.

## 1. Démarrage et données

1. Lancer `composer setup` pour une installation locale, ou `docker compose up --build`.
2. Ouvrir `http://localhost:4200` en local, ou l’URL Docker indiquée dans `README.md`.
3. Se connecter avec le compte de démonstration généré par le seeder.
4. Présenter le tableau de bord et les exploitations/bassins associés.

À expliquer : le seeder peut être relancé sans créer de doublons ; il n’est pas utilisé en production.

## 2. Isolation entre utilisateurs

1. Pour préparer deux comptes Responsables, promouvoir le compte de démo, puis le laisser créer un second compte via `POST /api/users` avec `role=responsable`.
2. Associer une exploitation au second compte dans le même endpoint, ou créer l’exploitation en étant connecté avec ce compte.
3. Revenir au premier compte et afficher ses listes : les enregistrements du second compte n’y apparaissent pas.
4. Présenter les tests qui demandent, modifient ou suppriment des identifiants étrangers et vérifient un 404 ainsi que la conservation des données.

À expliquer : l’API filtre les ressources par propriétaire ; une référence étrangère est également refusée par les Form Requests.

## 3. Rôles et autorisations

1. Promouvoir le compte de démo en administrateur avec `php artisan users:promote-admin test@example.com`.
2. Depuis un client API authentifié comme cet administrateur, montrer `GET /api/users`, la création d’un Agent/Responsable avec `POST /api/users`, puis l’affectation à une exploitation.
3. Montrer que les comptes non administrateurs reçoivent 403 sur ces routes ; l’Agent peut consulter les informations opérationnelles de son exploitation et créer des événements techniques, mais pas les modifier ou les supprimer.
4. Présenter `tests/Feature/Api/RoleAuthorizationTest.php` et le test d’inscription qui refuse l’auto-attribution du rôle Administrateur.

À expliquer : la gestion des comptes est disponible dans l’API protégée par Policy ; les inscriptions publiques commencent avec le rôle Agent sans exploitation. Le parcours d’administration n’a pas encore d’écran Angular dédié.

## 4. Ouverture et clôture d’un cycle

1. Ouvrir un cycle sur un bassin libre avec espèce, effectif et poids initial connus.
2. Essayer d’ouvrir un second cycle actif sur le même bassin : la validation refuse l’opération.
3. Enregistrer une mortalité et une récolte, puis afficher l’effectif recalculé.
4. Clôturer le cycle avec la date et le poids moyen final des poissons restants.
5. Présenter la fiche cycle, la traçabilité, le rapport CSV et l’impression PDF du navigateur.

À expliquer : le statut et l’effectif ne sont pas librement modifiables depuis le formulaire générique ; la fermeture utilise la route métier dédiée.

## 5. Vente et quantité récoltée

1. Ouvrir le bassin **Bassin test des ventes** et son cycle actif **Cycle prêt pour test de vente**.
2. Vérifier l’effectif de 175 poissons et la récolte de 18,5 kg encore sans vente.
3. Créer une vente liée à cette récolte, pour une quantité d’au plus 18,5 kg. Choisir le statut
   **payée** pour inclure immédiatement son montant dans les revenus encaissés.
4. Ouvrir les finances du cycle : une vente complète à 9 500/kg ajoute 175 750 aux revenus.
5. Si la vente est partielle, créer une seconde vente avec le reliquat. Essayer de dépasser le
   disponible doit renvoyer une erreur de validation ; une vente annulée libère sa quantité.

À expliquer : l’effectif diminue lors de l’enregistrement de la récolte (250 au départ, moins 15
mortalités et 60 poissons récoltés = 175 restants). La vente porte sur le poisson déjà récolté et
ne diminue pas une seconde fois l’effectif vivant. Seules les ventes payées augmentent les revenus
encaissés.

Sur les données de démo initiales, ouvrir **Granulés démarrage (stock critique)** (12 kg), cliquer
sur **Restocker** et ajouter 28 kg. Le stock passe à 40 kg et le journal enregistre une entrée.
Enregistrer ensuite une distribution de 2 kg sur le cycle test à 3 200/kg : le stock passe à 38 kg
et les dépenses alimentaires du cycle augmentent de 6 400. Le réapprovisionnement est un mouvement
d’inventaire ; son coût est imputé au cycle lorsque l’aliment est distribué.

## 6. Transaction et journal de stock

1. Présenter un aliment privé avec un stock connu.
2. Créer une distribution inférieure au stock disponible et vérifier le nouveau solde.
3. Ouvrir le journal de stock et montrer le type, la quantité, le solde avant et le solde après.
4. Tenter une distribution supérieure au solde : l’API la rejette et le stock ne passe pas sous zéro.
5. Modifier ou supprimer une distribution et vérifier que le stock est ajusté en conséquence.

À expliquer : la distribution et le mouvement de stock sont enregistrés dans une transaction ; un échec annule l’ensemble de l’opération.

## 7. Qualité de l’eau et carnet sanitaire

1. Ajouter deux prélèvements sur des dates différentes, dont un avec oxygène dissous inférieur à 3 mg/L.
2. Afficher l’alerte sur ce relevé et la série graphique avec le seuil critique.
3. Ajouter un traitement et ouvrir le carnet sanitaire.
4. Appliquer des filtres de bassin et de période, puis passer à la page suivante si nécessaire.
5. Ajouter un prélèvement avec un oxygène inférieur à 3 mg/L, laisser le worker traiter la tâche, puis afficher la notification privée sur le tableau de bord et la marquer comme lue.

À expliquer : la notification est mise en file d’attente et reste visible dans l’inbox de son propriétaire ; aucun envoi par courriel ou SMS n’est configuré.

## 8. FCR et portée des indicateurs

1. Pour un cycle clôturé, saisir les poids moyens de mortalités et le poids final si des poissons restent.
2. Afficher le FCR calculé et sa formule dans la fiche.
3. Enlever ou laisser manquer une donnée requise dans un cas de test, puis montrer les motifs d’indisponibilité.
4. Présenter le taux de mortalité et le coût enregistré par kg récolté.
5. Enregistrer une dépense d’énergie ou de main-d’œuvre et vérifier la marge recalculée sur la fiche de cycle.

À expliquer : le FCR est apparent et ne corrige pas l’humidité de l’aliment ; le coût/kg n’inclut que les dépenses saisies.

## 9. Vérifications automatisées

Depuis la racine du projet :

```bash
php artisan test --compact
vendor/bin/pint --dirty --test
```

Depuis `frontend/` :

```bash
npm run build
```

Dernière vérification : 84 tests, 635 assertions, Pint réussi, build Angular réussi et 75 routes API. La stack Docker a été reconstruite ; les trois conteneurs sont actifs et la migration des rôles est appliquée.

## Fin de démonstration

Résumer les fonctions montrées, les protections de propriétaire, les permissions et les transactions. Les rappels planifiés, services Python et volet riz restent à confirmer ou à cadrer ; le volet riz n’est pas inclus dans la version présentée.
