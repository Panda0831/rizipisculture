# Scénario de démonstration

Ce parcours montre l’isolation des données, les règles de cycle, l’atomicité du stock, les alertes, les indicateurs et les tests. Utiliser un environnement local avec le compte de démo, ou deux comptes de test distincts. Les identifiants de démo sont réservés au développement.

## 1. Démarrage et données

1. Lancer `composer setup` pour une installation locale, ou `docker compose up --build`.
2. Ouvrir `http://localhost:4200` en local, ou l’URL Docker indiquée dans `README.md`.
3. Se connecter avec le compte de démonstration généré par le seeder.
4. Présenter le tableau de bord et les exploitations/bassins associés.

À expliquer : le seeder peut être relancé sans créer de doublons ; il n’est pas utilisé en production.

## 2. Isolation entre utilisateurs

1. Créer ou utiliser un second compte dans l’environnement de démonstration.
2. Créer une exploitation et un bassin sous ce compte.
3. Revenir au premier compte et afficher ses listes : les enregistrements du second compte n’y apparaissent pas.
4. Présenter les tests d’API qui demandent, modifient ou suppriment des identifiants étrangers et vérifient un 404 ainsi que la conservation des données.

À expliquer : l’API filtre les ressources par propriétaire ; une référence étrangère est également refusée par les Form Requests.

## 3. Ouverture et clôture d’un cycle

1. Ouvrir un cycle sur un bassin libre avec espèce, effectif et poids initial connus.
2. Essayer d’ouvrir un second cycle actif sur le même bassin : la validation refuse l’opération.
3. Enregistrer une mortalité et une récolte, puis afficher l’effectif recalculé.
4. Clôturer le cycle avec la date et le poids moyen final des poissons restants.
5. Présenter la fiche cycle, la traçabilité, le rapport CSV et l’impression PDF du navigateur.

À expliquer : le statut et l’effectif ne sont pas librement modifiables depuis le formulaire générique ; la fermeture utilise la route métier dédiée.

## 4. Transaction et journal de stock

1. Présenter un aliment privé avec un stock connu.
2. Créer une distribution inférieure au stock disponible et vérifier le nouveau solde.
3. Ouvrir le journal de stock et montrer le type, la quantité, le solde avant et le solde après.
4. Tenter une distribution supérieure au solde : l’API la rejette et le stock ne passe pas sous zéro.
5. Modifier ou supprimer une distribution et vérifier que le stock est ajusté en conséquence.

À expliquer : la distribution et le mouvement de stock sont enregistrés dans une transaction ; un échec annule l’ensemble de l’opération.

## 5. Qualité de l’eau et carnet sanitaire

1. Ajouter deux prélèvements sur des dates différentes, dont un avec oxygène dissous inférieur à 3 mg/L.
2. Afficher l’alerte sur ce relevé et la série graphique avec le seuil critique.
3. Ajouter un traitement et ouvrir le carnet sanitaire.
4. Appliquer des filtres de bassin et de période, puis passer à la page suivante si nécessaire.
5. Ajouter un prélèvement avec un oxygène inférieur à 3 mg/L, laisser le worker traiter la tâche, puis afficher la notification privée sur le tableau de bord et la marquer comme lue.

À expliquer : la notification est mise en file d’attente et reste visible dans l’inbox de son propriétaire ; aucun envoi par courriel ou SMS n’est configuré.

## 6. FCR et portée des indicateurs

1. Pour un cycle clôturé, saisir les poids moyens de mortalités et le poids final si des poissons restent.
2. Afficher le FCR calculé et sa formule dans la fiche.
3. Enlever ou laisser manquer une donnée requise dans un cas de test, puis montrer les motifs d’indisponibilité.
4. Présenter le taux de mortalité et le coût enregistré par kg récolté.
5. Enregistrer une dépense d’énergie ou de main-d’œuvre et vérifier la marge recalculée sur la fiche de cycle.

À expliquer : le FCR est apparent et ne corrige pas l’humidité de l’aliment ; le coût/kg n’inclut que les dépenses saisies.

## 7. Vérifications automatisées

Depuis la racine du projet :

```bash
php artisan test --compact
vendor/bin/pint --dirty --test
```

Depuis `frontend/` :

```bash
npm run build
```

Les dernières valeurs consignées sont 78 tests, 612 assertions, Pint réussi et build Angular réussi. Relancer les commandes avant une présentation importante et remplacer ces valeurs par les résultats du jour si la branche a changé.

## Fin de démonstration

Résumer les fonctions montrées, les protections de propriétaire, les transactions et les limites actuelles. Les rôles, rappels planifiés, services Python et volet riz restent des pistes distinctes à confirmer avec le cahier des charges.
