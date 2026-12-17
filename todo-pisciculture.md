# Todo — Pisciculture Impact

> Feuille de route créée avant implémentation, basée sur le socle vérifié du commit `d5bd098` (84 tests, 635 assertions).
> Les cases ne sont cochées qu’après implémentation et vérification effective.

## État de départ et avancement

- Socle aquacole complet sur `d5bd098` : 12 ressources CRUD, rôles `administrateur` / `responsable` / `agent` côté API, stock transactionnel, alertes oxygène < 3 mg/L, FCR apparent, marge de cycle, carnet sanitaire, journal de stock et interface Angular.
- Progression du plan Impact : **17/18 tâches (94,4 %)**.

---

## 1. Interface d’administration & expérience par rôle

- [x] Ajouter `GET /api/me` retournant l’utilisateur connecté (`id`, `name`, `email`, `role`, `exploitation_id`, `exploitation`) pour piloter l’interface selon le rôle.
- [x] Charger et mémoriser l’utilisateur connecté dans `AuthService` (Angular) au démarrage et à la connexion/déconnexion.
- [x] Créer la page Angular **Gestion des comptes** (`/admin/utilisateurs`) réservée à l’`administrateur` : liste paginée, création d’un compte (`responsable` / `agent`), modification du rôle et affectation à une exploitation.
- [x] Adapter le menu latéral, le tableau de bord et les boutons CRUD selon le rôle (`agent` : masquer Ventes, Dépenses de cycle, Modifier/Supprimer ; `administrateur` : afficher le lien Gestion des comptes).
- [x] Tester `GET /api/me` et les droits d’accès associés côté PHPUnit.

## 2. Tableau de bord & pilotage visuel

- [x] Enrichir `GET /api/dashboard` (avec cache par utilisateur et masquage des données financières pour `agent`) :
  - Série mensuelle des ventes payées vs coûts enregistrés (6 derniers mois).
  - Répartition des coûts enregistrés (aliments vs autres catégories).
  - Top 5 des aliments sous le seuil minimum et résumé des cycles actifs (bassin, espèce, effectif courant, taux de mortalité).
- [x] Ajouter sur le tableau de bord Angular des graphiques SVG intégrés (revenus vs coûts mensuels, répartition des coûts) cohérents avec le design existant.
- [x] Ajouter les panneaux actionnables « Cycles actifs en un coup d’œil » et « Aliments à réapprovisionner » avec liens directs.
- [x] Tester les nouveaux agrégats du dashboard, l’isolation par propriétaire et le masquage pour `agent`.

## 3. Fiche Cycle & Bassin enrichie + actions rapides

- [x] Prendre en charge les `queryParams` de pré-remplissage (`cycle_elevage_id`, `bassin_id`, `exploitation_id`) dans `ResourceFormComponent`.
- [x] Ajouter sur la fiche d’un cycle actif une barre d’actions rapides (« Distribuer aliment », « Déclarer mortalité », « Ajouter dépense », « Enregistrer récolte », « Relever l’eau ») adaptée au rôle.
- [x] Ajouter sur la fiche cycle un bandeau synthétique (bassin, espèce, jours écoulés, jauge de survie effectif actuel / départ) et la courbe d’oxygène dissous associée.
- [x] Enrichir la fiche bassin (`bassins/:id`) avec le cycle actif en cours (si présent) et un raccourci vers ses événements.

## 4. Jeu de données de démonstration immersif

- [x] Enrichir `DemoDataSeeder` (strictement idempotent, ignoré en production) avec 2 exploitations, 3 bassins, 1 cycle clôturé complet (distributions, mortalités pesées, dépenses, récoltes, ventes payées pour FCR et marge) et 1 cycle actif (alerte O₂ < 3 mg/L, traitement, aliment sous le seuil).
- [x] Mettre à jour/vérifier `DemoSeederTest` (relance double sans duplication).
- [ ] Mettre à jour `DEMONSTRATION.md` et `README.md` si nécessaire pour refléter le parcours enrichi.

## 5. Vérification finale

- [x] Exécuter `php artisan test --compact` (86 tests, 657 assertions) et `vendor/bin/pint --dirty --test` sans erreur.
- [x] Exécuter `npm run build` dans `frontend/` sans erreur.
