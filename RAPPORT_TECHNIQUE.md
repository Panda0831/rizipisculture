# Rapport technique — Rizipisciculture

**Version de travail :** 17 décembre 2026  
**Périmètre :** application de gestion aquacole en architecture web, backend Laravel, frontend Angular et base SQLite.  
**Statut :** rapport établi à partir du dépôt et des vérifications automatisées disponibles. Les fonctions non réalisées ou les limites de mesure sont indiquées comme telles.

\newpage

## 1. Résumé du projet

Rizipisciculture est une application destinée au suivi courant d’une exploitation aquacole. Elle regroupe les données d’exploitations, bassins, espèces, cycles d’élevage, aliments, distributions, mortalités, mesures de l’eau, traitements, récoltes et ventes. Le système met l’accent sur le suivi d’un cycle depuis l’introduction des alevins jusqu’aux récoltes et factures.

Le produit comprend un backend Laravel exposant une API authentifiée, une interface Angular servie séparément en développement, et une configuration Docker Compose pour exécuter frontend et backend ensemble. Les utilisateurs accèdent à leurs propres données. Les référentiels communs d’espèces et d’aliments sont traités à part afin d’empêcher leur modification par un compte qui ne les possède pas.

Les fonctions centrales comprennent les opérations CRUD, la validation métier, les transactions sur les stocks, les alertes de qualité d’eau, le tableau de bord, le carnet sanitaire, l’historique de stock, les rapports de cycle et un indicateur de conversion alimentaire. Le volet de gestion du riz reste à cadrer ; les services Python évoqués dans l’architecture initiale ne sont pas implémentés.

Le dépôt est une base fonctionnelle pour une instance unique de petite taille. Il ne constitue pas encore une plateforme multi-serveurs ni un outil réglementaire certifié. Les sauvegardes, le suivi opérationnel et l’évaluation sur données réelles restent nécessaires avant un usage de production à grande échelle.

\newpage

## 2. Besoin et objectifs

Le suivi d’une ferme peut être dispersé entre cahiers, feuilles de calcul et documents de vente. Cette dispersion rend plus difficile la comparaison des cycles, le contrôle des stocks et la compréhension de l’évolution de la biomasse. Le projet rassemble ces informations autour de l’exploitation, du bassin et du cycle d’élevage.

Les objectifs fonctionnels sont de permettre la saisie des événements importants, de conserver les relations entre eux, de calculer les indicateurs dont les données sources sont disponibles et de signaler quelques situations nécessitant une attention. Le tableau de bord présente notamment les cycles actifs, les poissons en élevage, les stocks sous leur seuil et les ventes payées.

Les objectifs techniques sont une séparation claire entre interface, règles métier et persistance, une validation serveur indépendante de l’interface et une isolation stricte des données par utilisateur. Les opérations sensibles doivent préserver la cohérence même si une étape échoue. C’est particulièrement important lorsque la quantité d’aliment stockée est ajustée en même temps qu’une distribution est enregistrée.

Le système ne cherche pas à remplacer un protocole zootechnique. Les indicateurs sont produits à partir des données effectivement saisies et leur disponibilité est signalée quand une mesure manque.

\newpage

## 3. Périmètre fonctionnel

Le périmètre aquacole couvre les exploitations et leurs bassins, les espèces élevées, ainsi que l’ouverture, le suivi et la fermeture d’un cycle. Les mouvements d’élevage consignés comprennent les distributions d’aliments, les mortalités et les récoltes. Les prélèvements décrivent des paramètres de qualité de l’eau ; les traitements sont rattachés à un bassin et éventuellement à un cycle.

Les ventes sont reliées aux récoltes. Le système peut donc présenter une chaîne de traçabilité reliant le cycle, ses récoltes, les ventes et les factures. Un rapport CSV chronologique peut être téléchargé pour un cycle ; la fiche cycle peut également être imprimée depuis le navigateur et exportée en PDF via la boîte de dialogue d’impression.

Les référentiels communs sont visibles mais protégés en écriture. Les aliments liés à une exploitation sont gérés par son propriétaire. Un journal de stock append-only conserve les entrées, sorties, restitutions et ajustements avec les quantités avant et après mouvement.

Le périmètre exclut actuellement les parcelles et campagnes riz, l’allocation d’eau à ces cultures, les rôles détaillés, les rappels planifiés et les services spécialisés Python. Ces fonctions doivent être confirmées avec le besoin universitaire avant leur conception.

\newpage

## 4. Architecture applicative

Le frontend Angular fournit les vues de connexion, de tableau de bord, de gestion des ressources et de détails de cycle. Les ressources disposent de formulaires et listes réutilisables, tandis que les besoins propres aux exploitations, cycles, graphiques ou journaux ont des vues dédiées. Le frontend appelle les routes API avec le client HTTP Angular.

Le backend Laravel applique l’authentification de session, reçoit les requêtes, valide les entrées avec des Form Requests, applique les règles des contrôleurs et utilise les modèles Eloquent pour accéder à SQLite. Les services isolent certaines opérations plus délicates : gestion des mouvements de stock, calcul de marge, calcul du FCR et mise en cache du tableau de bord.

En développement local, le serveur Angular sur le port 4200 relaie les routes API et d’authentification vers Laravel sur le port 8000 par le proxy configuré. Cette origine côté navigateur simplifie la session et le cookie XSRF. En Docker, Nginx du frontend transmet les routes concernées au backend ; le point d’entrée exposé est indiqué dans le README.

La configuration Compose comprend les services backend et frontend. Le stockage persistant de la base et des fichiers repose sur le volume Docker nommé. Le déploiement de production documenté requiert une clé applicative et une URL HTTPS, désactive le debug et ne lance pas les données de démonstration.

\newpage

## 5. Organisation des données

Le modèle relationnel suit les relations du domaine. Une exploitation appartient à un utilisateur et contient des bassins. Un bassin est rattaché à une espèce de cycle et peut avoir au plus un cycle actif. Un cycle possède plusieurs distributions, mortalités, relevés d’eau, traitements et récoltes. Une récolte peut être associée à plusieurs ventes.

Les clés étrangères garantissent l’existence des enregistrements référencés et définissent le comportement lors des suppressions. Des contraintes et index soutiennent les règles qui doivent rester vraies en base, notamment l’unicité du cycle actif par bassin lorsque le moteur le permet. La validation Laravel fournit un retour explicite en amont.

Les quantités sont stockées avec des types numériques décimaux adaptés aux unités utilisées. Les dates de cycle sont stockées comme dates ; les événements possèdent leur date propre. Les sommes de tableau de bord et rapports sont dérivées des enregistrements liés plutôt que saisies séparément.

Le journal des mouvements de stock contient des instantanés du nom de l’aliment, de la quantité, du solde avant et du solde après. Cette duplication intentionnelle permet de garder une entrée lisible même si le référentiel associé évolue. Les schémas et modèles sont décrits dans `MCD_MLD.md` et `modele_impl.md`.

\newpage

## 6. Sécurité et isolation des comptes

L’API métier est protégée par l’authentification de session Laravel. L’interface récupère le cookie XSRF avant d’envoyer une requête qui modifie les données. Les routes exigent une session authentifiée ; les routes API ne sont pas configurées comme une API publique à jetons.

Les contrôleurs construisent leurs requêtes à partir de l’utilisateur connecté. Pour les ressources liées, l’accès est filtré en remontant les relations jusqu’à l’exploitation propriétaire. Les Form Requests vérifient aussi que les références proposées appartiennent au périmètre du compte. Un identifiant connu d’un autre compte ne permet donc pas d’accéder à sa ressource ; les tests vérifient les réponses 404 et l’absence de mutation des données étrangères.

Les espèces communes et les aliments communs ont des règles d’écriture spécifiques. Les distributions historiques liées à des aliments partagés ou étrangers ne peuvent pas être utilisées pour provoquer un mouvement sur le stock d’un autre propriétaire.

Les secrets de production ne doivent pas être inclus dans les images ou versions du dépôt. L’exemple de configuration de production exige `APP_KEY` et `APP_URL`; le debug doit rester désactivé. Une instance exposée doit être placée derrière un reverse proxy TLS. Des politiques Laravel et des rôles applicatifs distincts ne sont pas encore implémentés.

\newpage

## 7. Validation des entrées

Les Form Requests portent la validation des douze ressources, des filtres de cycle et de la fermeture d’un cycle. Elles définissent les champs permis, les types, les longueurs, les bornes numériques et les références acceptées. Le contrôleur réutilisable appelle la requête appropriée, puis délègue au besoin les règles métier transversales.

Les règles de cycle empêchent les dates futures, la modification des paramètres initiaux après l’ouverture et l’écriture directe du statut calculé côté serveur. Une route dédiée ferme le cycle après vérification du statut. L’effectif actuel reste calculé à partir des mortalités et récoltes et n’est pas écrasé par une valeur arbitraire lors de la fermeture.

La validation d’une référence ne se limite pas à vérifier que son identifiant existe. Elle vérifie aussi le propriétaire et la cohérence des relations. Par exemple, un prélèvement ou un traitement rattaché à un cycle doit correspondre au bassin choisi.

La validation du navigateur améliore l’expérience, mais elle ne constitue pas la frontière de sécurité. Les mêmes contraintes importantes sont imposées par l’API, afin qu’un client modifié ne puisse pas contourner les règles métier.

\newpage

## 8. Transactions et stock d’aliments

Une distribution influence à la fois l’historique de consommation et le stock disponible. Le service de stock réalise l’écriture de la distribution et l’ajustement associé dans une transaction. Il verrouille l’enregistrement d’aliment lorsqu’il est possible de le faire, vérifie le solde disponible et refuse une opération qui le rendrait négatif.

Lorsqu’une distribution est modifiée, l’ancien mouvement est compensé avant l’application des nouvelles quantités ; lors de sa suppression, la quantité est restituée. Ces opérations demeurent atomiques : si une validation ou une écriture échoue, l’ensemble de la transaction est annulé.

Le journal append-only enregistre le type de mouvement, sa quantité et les soldes avant/après. Les opérations correctives sont ajoutées sous forme d’ajustement ; les lignes existantes ne sont pas proposées en modification ou suppression depuis l’API. Cette approche facilite le rapprochement entre quantité attendue et quantité courante.

Le montant des distributions est calculé à partir de la quantité et du prix unitaire enregistrés. Les valeurs sont historisées afin qu’une évolution ultérieure du prix du catalogue ne modifie pas rétroactivement le coût d’un cycle.

\newpage

## 9. Cycles et calculs zootechniques

Un cycle commence avec un effectif initial, une date, un bassin et une espèce. L’application interdit deux cycles en cours dans le même bassin. L’effectif courant est mis à jour par les déclarations de mortalité et de récolte, puis conservé au moment de la clôture. Le statut est géré par le serveur.

Le FCR affiché est un **FCR apparent opérationnel** : quantité d’aliment distribuée enregistrée en kilogrammes divisée par le gain de biomasse estimé en kilogrammes. Le gain est calculé comme la biomasse récoltée, plus biomasse des mortalités déclarées et pesées, plus biomasse restante à la clôture, moins biomasse initiale.

Les mortalités utilisent le poids moyen renseigné sur leur déclaration. La biomasse finale utilise l’effectif courant et le poids moyen final saisi lors de la fermeture. Quand le cycle est actif, qu’un poids requis manque ou que le gain calculé est nul ou négatif, l’API retourne un résultat indisponible avec des motifs. Les utilisateurs peuvent compléter les données au fil du cycle.

Cet indicateur ne corrige pas l’humidité de l’aliment et ne remplace pas une mesure normalisée de matière sèche. Sa précision dépend des pesées et de l’exhaustivité des événements saisis. Le rapport de cycle mentionne cette limite au lieu de présenter le calcul comme une mesure exhaustive.

\newpage

## 10. Eau, santé et alertes

Les prélèvements enregistrent les paramètres disponibles pour suivre la qualité de l’eau dans un bassin et éventuellement un cycle. Un seuil critique d’oxygène dissous inférieur à 3 mg/L génère une alerte sur le prélèvement. Les séries d’oxygène peuvent être consultées sous forme de graphique, avec la ligne de seuil visible.

Les traitements indiquent le produit, le motif, la quantité appliquée et l’éventuel arrêt de récolte. Les mesures et traitements sont rassemblés dans le carnet sanitaire paginé. Les filtres permettent de cibler le bassin ou l’exploitation, et les requêtes demeurent limitées au propriétaire.

Le système place une notification privée en file d’attente lorsqu’un prélèvement franchit le seuil à la baisse. Elle est stockée dans l’inbox de l’utilisateur propriétaire du bassin. Le tableau de bord affiche les alertes récentes et permet de les marquer comme lues. Le worker peut réessayer trois fois une tâche échouée ; les alertes ne sont pas encore envoyées par courriel ou SMS et aucun rappel planifié n’est défini.

Les relevés ne sont pas interprétés comme un diagnostic biologique. La valeur enregistrée doit être vérifiée avec l’instrument et le protocole de mesure utilisés sur le terrain.

\newpage

## 11. Indicateurs et rapports

Le tableau de bord agrège les données du propriétaire : nombre d’exploitations et bassins, cycles actifs, poissons en élevage, aliments sous le seuil minimum et montant des ventes payées. Une mise en cache par utilisateur, de courte durée, réduit les requêtes répétées. Les mutations API qui touchent les indicateurs invalident immédiatement le cache correspondant ; la durée d’une minute sert de limite de fraîcheur en cas de changement hors de l’API.

La marge enregistrée de cycle déduit les distributions alimentaires et les dépenses non alimentaires saisies (énergie, main-d’œuvre, transport, alevins, traitement, entretien ou autre) des ventes payées. Le coût enregistré par kg divise ces dépenses saisies par le poids total récolté ; les coûts omis et la biomasse encore en bassin ne sont pas inclus, donc ce n’est pas un coût complet ni un bénéfice comptable.

Le taux de mortalité affiché rapporte le nombre total de poissons déclarés morts à l’effectif initial. Il dépend de la saisie complète des mortalités et n’est pas plafonné à 100 % afin de révéler d’éventuelles incohérences de saisie.

L’export CSV compile les événements connus d’un cycle dans un ordre chronologique. La fiche détaillée peut être imprimée en PDF par le navigateur, ce qui évite de dépendre d’un moteur PDF serveur. L’export conserve les filtres d’accès du propriétaire et s’appuie sur les informations déjà liées au cycle.

Les indicateurs et exports doivent être comparés aux registres de terrain avant toute décision économique importante. Leur fiabilité dépend des dates, quantités et statuts saisis.

\newpage

## 12. Interface et expérience utilisateur

Les écrans CRUD génériques évitent de répéter la même structure de liste et de formulaire. Les colonnes et champs sont configurés par ressource. La pagination et la recherche sont prises en charge côté API ; les paramètres de page sont bornés pour empêcher une requête de demander un volume arbitraire.

Les pages dédiées regroupent les tâches qui demandent davantage de contexte : tableau de bord, exploitation, historique de stock, carnet sanitaire et fiche cycle. La fiche cycle combine la traçabilité, les données financières partielles, l’export, l’impression et le FCR lorsque les informations nécessaires sont disponibles.

Les états de chargement, d’erreur et d’absence de résultats sont présentés à l’utilisateur. L’interface affiche les motifs lorsqu’un indicateur ne peut pas être calculé, ce qui indique quelles données compléter. La validation serveur reste affichée au formulaire lorsqu’une requête est rejetée.

Le port de développement est 4200 pour Angular ; le backend local est servi sur 8000. Docker compose les services et expose l’application à l’adresse documentée dans le README. Ces deux modes de lancement ont des routes d’origine et de proxy différentes, mais reposent sur le même mécanisme de session.

\newpage

## 13. Tests et assurance qualité

Les tests de fonctionnalités Laravel utilisent SQLite et la base réinitialisée entre les tests. La suite vérifie les réponses API, l’isolation entre propriétaires, les validations, les transactions de stock, les règles de cycle, les indicateurs, les exports et les événements sanitaires. Des tests dédiés vérifient que les données d’un autre utilisateur restent inaccessibles et inchangées.

Au 17 décembre 2026, la dernière exécution consignée de `php artisan test --compact` rapporte 78 tests réussis et 612 assertions. Le contrôle de style Pint passe sur les modifications PHP. Le build Angular (`npm run build` depuis `frontend/`) passe également. Le nombre de routes API déclaré est de 72.

Ces résultats prouvent que les scénarios automatisés présents fonctionnent dans l’environnement d’exécution du dépôt. Ils ne prouvent pas l’absence de défauts dans chaque navigateur, moteur de base de données, configuration réseau ou environnement de production. Les tests de charge, d’accessibilité et d’intégration avec du matériel réel ne sont pas inclus.

Pour reproduire les vérifications, préparer le projet avec `composer setup`, puis exécuter la suite PHP et le build Angular. Les commandes de lancement et les options Docker se trouvent dans `README.md`.

\newpage

## 14. Installation, déploiement et exploitation

En local, `composer setup` installe les dépendances, prépare `.env`, la clé et SQLite si nécessaire, exécute les migrations et le seeder, puis construit les assets. Laravel se lance sur le port 8000 ; Angular utilise `npm start` sur le port 4200 et son fichier proxy.

Docker Compose prépare les services et exécute migrations et seeder au démarrage local. Le seeder est idempotent et destiné au développement. Le volume nommé maintient la base au-delà de l’arrêt des conteneurs. `docker compose down -v` supprime ce volume et ses données ; cette commande doit être utilisée avec prudence.

La configuration de production utilise un overlay, exige une clé et une URL publique HTTPS et désactive le debug. Le backend ne seeding pas le compte de démonstration en production. SQLite est configuré pour une instance unique ; cette configuration demande une stratégie de sauvegarde du volume et un contrôle régulier de son intégrité.

Avant d’exposer l’application, l’exploitant doit fournir les secrets hors du dépôt, configurer TLS, limiter l’accès au serveur, surveiller l’espace disque, planifier les sauvegardes et tester une restauration. Une procédure de mise à jour doit inclure les migrations et le contrôle de santé des services.

\newpage

## 15. Limites, risques et prochaines étapes

Le modèle de permissions repose aujourd’hui sur l’isolation par propriétaire et des règles explicites dans les contrôleurs et Form Requests. Une matrice de rôles administrateur, responsable et agent n’est pas disponible. Sanctum n’est pas configuré, car l’interface utilise une session sur même origine ; la nécessité d’un client API externe doit être décidée avant d’ajouter une seconde stratégie d’authentification.

Le volet riz et les services Python sont des éléments d’architecture envisagés, pas du code livré. Les rappels planifiés, les envois email/SMS, les sauvegardes automatisées et les métriques de fonctionnement restent à concevoir. Le calcul de FCR est estimatif, et la marge financière n’intègre que les ventes payées et l’aliment enregistré.

Les prochaines étapes recommandées sont de faire valider le périmètre par les utilisateurs, d’essayer la saisie sur des données représentatives, d’évaluer les unités et conventions utilisées sur le terrain, puis d’implémenter les rôles ou fonctions complémentaires seulement si le cahier des charges les demande. Il faut aussi documenter la restauration d’une sauvegarde avant l’ouverture à des utilisateurs réels.

## Références du dépôt

- `README.md` : installation, lancement, configuration Docker et tests.
- `todo.md` : état des fonctions et dernière vérification.
- `MCD_MLD.md` : modèle conceptuel et schéma relationnel.
- `modele_impl.md` : modèles Eloquent et relations.
- `app/Services/` : logique de stock, finance, FCR et cache du tableau de bord.
- `tests/Feature/Api/` : scénarios API automatisés.
