# Backlog produit — Rizipisciculture

> Reformulation en user stories du backlog de `todo.md` au commit `5c4fc4e`
> (16/12/2026). Les critères d'acceptation explicitent les résultats attendus.
> Pour l'état d'avancement actuel, consulter [`todo.md`](todo.md).

## Gestion de l'exploitation

### US-01 — Accéder à mes données de façon sécurisée

**En tant qu'utilisateur connecté, je veux consulter et gérer uniquement les données de mes
exploitations, afin de préserver leur confidentialité.**

Critères d'acceptation :

- L'API exige une session authentifiée.
- Les lectures, créations, modifications et suppressions sont limitées au périmètre autorisé.
- Une référence vers une donnée appartenant à une autre exploitation est refusée.
- Les erreurs de validation sont explicites.

### US-02 — Gérer mes exploitations

**En tant que gestionnaire, je veux créer et mettre à jour mes exploitations, afin de décrire
les lieux où se déroule la production.**

Critères d'acceptation :

- Je peux consulter, créer, modifier et supprimer une exploitation selon les règles de
  suppression des données liées.
- Les champs requis et leurs formats sont validés.
- Un utilisateur ne peut pas consulter ou modifier l'exploitation d'un autre utilisateur.

### US-03 — Gérer les bassins

**En tant que gestionnaire, je veux organiser les bassins de mes exploitations, afin de suivre
la production par unité d'élevage.**

Critères d'acceptation :

- Chaque bassin est rattaché à une exploitation autorisée.
- Je peux renseigner ses caractéristiques, dont le type, la superficie et la capacité.
- Les listes et fiches de bassins restent limitées à mon périmètre.

### US-04 — Consulter les espèces élevées

**En tant que gestionnaire, je veux gérer les espèces et leurs paramètres, afin de choisir
l'espèce adaptée à un cycle.**

Critères d'acceptation :

- Une espèce expose au minimum son nom commun, son nom scientifique et ses paramètres utiles.
- La visibilité et la modification des espèces respectent leur propriétaire et les règles de
  partage définies.

## Cycles d'élevage

### US-05 — Ouvrir et clôturer un cycle

**En tant que gestionnaire, je veux ouvrir puis clôturer un cycle dans un bassin, afin de suivre
une période d'élevage complète.**

Critères d'acceptation :

- Un cycle relie un bassin et une espèce et conserve ses dates, son statut et son effectif.
- Un bassin ne peut pas avoir plusieurs cycles actifs simultanément.
- L'ouverture, la clôture et les événements du cycle respectent les règles métier et les dates
  autorisées.
- Je peux consulter l'historique des cycles par bassin et exploitation.

### US-06 — Suivre l'effectif

**En tant que gestionnaire, je veux que les mortalités et récoltes actualisent l'effectif du
cycle, afin de connaître les poissons encore présents.**

Critères d'acceptation :

- Les mortalités et les poissons récoltés sont pris en compte dans le calcul de l'effectif.
- L'effectif ne devient pas négatif.
- L'effectif calculé est conservé à la clôture du cycle.

## Aliments et stocks

### US-07 — Gérer les aliments et leurs stocks

**En tant que gestionnaire, je veux maintenir les aliments et les quantités disponibles, afin
de planifier les distributions.**

Critères d'acceptation :

- Je peux gérer les aliments autorisés pour mon exploitation.
- Une distribution ne peut pas faire passer le stock sous zéro.
- Les mouvements liés à une création, modification ou suppression sont cohérents et
  transactionnels.
- Le stock faible est signalé à l'utilisateur.

### US-08 — Enregistrer la consommation d'un cycle

**En tant que gestionnaire, je veux enregistrer chaque distribution d'aliment par cycle, afin
de connaître les quantités et coûts consommés.**

Critères d'acceptation :

- Une distribution indique au minimum l'aliment, le cycle, la date et la quantité.
- Le stock est ajusté de manière atomique.
- Le montant de la distribution est calculé et conservé pour l'historique.
- Les consommations peuvent être ventilées par aliment et par cycle.

### US-09 — Évaluer la conversion alimentaire

**En tant que gestionnaire, je veux consulter le taux de conversion alimentaire d'un cycle, afin
d'évaluer l'efficacité de l'alimentation.**

Critères d'acceptation :

- Le calcul utilise les quantités distribuées et le gain de biomasse défini par la règle métier.
- La définition, les données requises et les limites du calcul sont documentées.
- Le résultat n'est pas présenté comme fiable si les données nécessaires manquent.

## Eau et suivi sanitaire

### US-10 — Enregistrer la qualité de l'eau

**En tant que technicien, je veux enregistrer les mesures d'eau d'un bassin, afin de repérer
rapidement des conditions défavorables aux poissons.**

Critères d'acceptation :

- Un prélèvement peut contenir le pH, la température, l'oxygène et les autres paramètres suivis.
- Un prélèvement lié à un cycle appartient au même bassin que ce cycle.
- Les valeurs et la date de mesure sont validées.

### US-11 — Repérer les seuils critiques

**En tant que technicien, je veux voir les mesures qui dépassent les seuils critiques, afin
d'intervenir rapidement.**

Critères d'acceptation :

- Les seuils métier sont définis et visibles avec les alertes.
- Une mesure critique est identifiable dans la fiche et l'historique du bassin.
- Les mesures successives peuvent être consultées sous forme d'historique graphique.

### US-12 — Tenir le carnet sanitaire

**En tant que gestionnaire, je veux enregistrer les traitements et interventions sanitaires,
afin de conserver l'historique des soins apportés aux poissons.**

Critères d'acceptation :

- Un traitement peut être rattaché à un bassin et, si nécessaire, à un cycle de ce bassin.
- Les informations du traitement et ses dates sont consultables par bassin ou cycle.
- Le carnet sanitaire regroupe les prélèvements et traitements associés.

## Récoltes, ventes et traçabilité

### US-13 — Enregistrer les récoltes

**En tant que gestionnaire, je veux enregistrer les quantités récoltées, afin de suivre la
production et mettre à jour l'effectif du cycle.**

Critères d'acceptation :

- Une récolte est rattachée à un cycle et conserve sa date, sa quantité et les informations de
  poids prévues par le modèle.
- Le nombre de poissons récoltés participe au calcul de l'effectif restant.
- Les récoltes d'un cycle sont consultables dans leur historique.

### US-14 — Enregistrer les ventes

**En tant que gestionnaire, je veux enregistrer les ventes issues de la production, afin de
suivre les clients, les quantités vendues et les recettes.**

Critères d'acceptation :

- Une vente conserve le client, la date, la quantité, le prix et le montant.
- Le montant total est cohérent avec le prix et la quantité enregistrés.
- Une facture ou une référence de vente peut être retrouvée depuis l'historique.

### US-15 — Suivre la rentabilité d'un cycle

**En tant que gestionnaire, je veux comparer les recettes et les coûts d'un cycle, afin
d'estimer sa rentabilité.**

Critères d'acceptation :

- Les recettes et catégories de coûts prises en compte sont explicites.
- Le résultat peut être consulté par cycle.
- Un coût non enregistré n'est pas présenté comme une dépense connue.

### US-16 — Retrouver l'origine d'une vente

**En tant que gestionnaire, je veux relier les cycles, récoltes et ventes, afin de retracer le
parcours de la production.**

Critères d'acceptation :

- Depuis un cycle, je peux consulter ses récoltes et les ventes correspondantes.
- Les références et factures sont accessibles dans la chaîne de traçabilité.
- La consultation respecte les droits d'accès aux exploitations.

## Pilotage et livrables

### US-17 — Piloter l'exploitation depuis un tableau de bord

**En tant que gestionnaire, je veux voir les indicateurs clés de mes exploitations, afin de
repérer les situations nécessitant une action.**

Critères d'acceptation :

- Le tableau de bord présente des indicateurs par exploitation.
- Il expose les statistiques globales et les graphiques définis pour les cycles, les stocks et
  les résultats.
- Les données affichées sont limitées au périmètre de l'utilisateur.

### US-18 — Exporter les rapports

**En tant que gestionnaire, je veux exporter les données et rapports de production, afin de les
partager et de les archiver.**

Critères d'acceptation :

- Les rapports couvrent les indicateurs et événements métier pertinents.
- Les exports PDF et CSV sont lisibles et respectent les filtres et droits d'accès.

### US-19 — Recevoir des alertes et rappels

**En tant que gestionnaire, je veux être averti des événements importants, afin de ne pas manquer
une intervention ou un suivi nécessaire.**

Critères d'acceptation :

- Les alertes reposent sur des règles et seuils métier configurés.
- Une notification identifie l'événement et l'exploitation concernée.
- Les rappels et leur canal d'envoi sont définis selon le périmètre validé.

## Éléments transverses du backlog initial

- **Accès API externe** : décider si les clients autres que l'application Angular doivent utiliser
  Sanctum ou un autre mécanisme.
- **Rôles** : confirmer les rôles requis par le cahier des charges et appliquer les droits
  correspondants côté serveur.
- **Volet riz** : valider le périmètre avant de concevoir les parcelles, campagnes, allocations
  d'eau et opérations d'irrigation.
- **Socle et qualité** : conserver les migrations, factories, tests, scripts de lancement, modèle
  de données, documentation technique et scénario de démonstration.
