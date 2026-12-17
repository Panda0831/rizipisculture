<?php

namespace Database\Seeders;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\DistributionAliment;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\MouvementStock;
use App\Models\PrelevementEau;
use App\Models\Recolte;
use App\Models\Traitement;
use App\Models\User;
use App\Models\Vente;
use App\Notifications\OxygenCritiqueNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $user = User::query()->where('email', 'test@example.com')->first();
        if (! $user) {
            return;
        }

        $exploitation = Exploitation::query()->firstOrCreate(
            ['user_id' => $user->id, 'nom' => 'Ferme piscicole de démonstration'],
            [
                'adresse' => 'Antananarivo, Madagascar',
                'superficie_ha' => 1.25,
                'telephone' => '+261 34 00 000 00',
                'numero_siret' => '12345678901234',
                'description' => 'Exploitation principale de démonstration pour découvrir le suivi complet.',
            ],
        );

        $annexe = Exploitation::query()->firstOrCreate(
            ['user_id' => $user->id, 'nom' => 'Station aquacole Est'],
            [
                'adresse' => 'Toamasina, Madagascar',
                'superficie_ha' => 0.85,
                'telephone' => '+261 34 11 223 34',
                'description' => 'Exploitation secondaire dédiée au grossissement en vivier.',
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrateur Démo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'agent@example.com'],
            [
                'name' => 'Agent Terrain Démo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_AGENT,
                'exploitation_id' => $exploitation->id,
                'email_verified_at' => now(),
            ],
        );

        $bassin = Bassin::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Bassin de démonstration'],
            [
                'type' => 'etang',
                'superficie_m2' => 500,
                'profondeur_m' => 1.5,
                'capacite_m3' => 750,
                'surface_eau_m2' => 500,
                'actif' => true,
                'observations' => 'Étang principal pour le cycle actif.',
            ],
        );

        $bassinHistorique = Bassin::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Étang Sud (cycle clôturé)'],
            [
                'type' => 'etang',
                'superficie_m2' => 400,
                'profondeur_m' => 1.4,
                'capacite_m3' => 560,
                'surface_eau_m2' => 400,
                'actif' => true,
                'observations' => 'Bassin utilisé pour la démonstration du FCR et de la marge.',
            ],
        );

        $bacAlevinage = Bassin::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Bac d’alevinage Nord'],
            [
                'type' => 'bac',
                'superficie_m2' => 60,
                'profondeur_m' => 1.0,
                'capacite_m3' => 60,
                'surface_eau_m2' => 60,
                'actif' => true,
                'observations' => 'Bac dédié au pré-grossissement de Carpe Royale.',
            ],
        );

        $bassinVentes = Bassin::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Bassin test des ventes'],
            [
                'type' => 'vivier',
                'superficie_m2' => 120,
                'profondeur_m' => 1.2,
                'capacite_m3' => 144,
                'surface_eau_m2' => 120,
                'actif' => true,
                'observations' => 'Bassin de démonstration pour tester récoltes, ventes et revenus.',
            ],
        );

        $vivierEst = Bassin::query()->firstOrCreate(
            ['exploitation_id' => $annexe->id, 'nom' => 'Vivier Est'],
            [
                'type' => 'vivier',
                'superficie_m2' => 180,
                'profondeur_m' => 1.2,
                'capacite_m3' => 216,
                'surface_eau_m2' => 180,
                'actif' => true,
                'observations' => 'Vivier de grossissement avec historique de production.',
            ],
        );

        $tilapia = Espece::query()->firstOrCreate(
            ['user_id' => $user->id, 'nom_commun' => 'Tilapia de démonstration'],
            [
                'nom_scientifique' => 'Oreochromis niloticus',
                'nom_local' => 'Tilapia',
                'temperature_min' => 24,
                'temperature_max' => 32,
                'ph_min' => 6.5,
                'ph_max' => 8.5,
                'description' => 'Espèce privée créée pour le jeu de données de démonstration.',
            ],
        );

        $carpe = Espece::query()->firstOrCreate(
            ['user_id' => $user->id, 'nom_commun' => 'Carpe Royale (démo)'],
            [
                'nom_scientifique' => 'Cyprinus carpio',
                'nom_local' => 'Trondro',
                'temperature_min' => 18,
                'temperature_max' => 28,
                'ph_min' => 6.5,
                'ph_max' => 8.0,
                'description' => 'Espèce rustique adaptée aux bassins d’altitude.',
            ],
        );

        $alimentCroissance = Aliment::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Granulés croissance (démo)'],
            [
                'type' => 'Granulés',
                'proteines_pourcent' => 30,
                'prix_unitaire' => 2500,
                'unite' => 'kg',
                'stock_actuel' => 145,
                'stock_minimum' => 25,
            ],
        );

        $alimentDemarrage = Aliment::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Granulés démarrage (stock critique)'],
            [
                'type' => 'Granulés fins',
                'proteines_pourcent' => 38,
                'prix_unitaire' => 3200,
                'unite' => 'kg',
                'stock_actuel' => 12,
                'stock_minimum' => 30,
            ],
        );

        Aliment::query()->firstOrCreate(
            ['exploitation_id' => $annexe->id, 'nom' => 'Son de riz enrichi (stock critique)'],
            [
                'type' => 'Farine',
                'proteines_pourcent' => 18,
                'prix_unitaire' => 1400,
                'unite' => 'kg',
                'stock_actuel' => 8,
                'stock_minimum' => 20,
            ],
        );

        // 1. Cycle actif principal (Tilapia, avec alerte oxygène et historique de relevés)
        $cycleActif = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bassin->id, 'notes' => '[DEMO] Cycle de démonstration'],
            [
                'espece_id' => $tilapia->id,
                'date_debut' => now()->subMonths(2)->toDateString(),
                'date_fin' => null,
                'statut' => 'en_cours',
                'effectif_depart' => 1000,
                'effectif_actuel' => 970,
                'poids_moyen_depart_g' => 5,
                'densite_alevins_m2' => 2,
            ],
        );

        DistributionAliment::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleActif->id, 'observations' => '[DEMO] Distribution active 1'],
            [
                'aliment_id' => $alimentCroissance->id,
                'date_distribution' => now()->subDays(18)->toDateString(),
                'quantite_kg' => 25,
                'prix_unitaire_kg' => 2500,
                'montant_total' => 62500,
            ],
        );

        DistributionAliment::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleActif->id, 'observations' => '[DEMO] Distribution active 2'],
            [
                'aliment_id' => $alimentCroissance->id,
                'date_distribution' => now()->subDays(5)->toDateString(),
                'quantite_kg' => 30,
                'prix_unitaire_kg' => 2500,
                'montant_total' => 75000,
            ],
        );

        DepenseCycle::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleActif->id, 'description' => '[DEMO] Alevins Tilapia lot actif'],
            [
                'date_depense' => now()->subMonths(2)->toDateString(),
                'categorie' => 'alevins',
                'montant' => 180000,
            ],
        );

        Mortalite::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleActif->id, 'observations' => '[DEMO] Mortalité initiale'],
            [
                'date_deces' => now()->subDays(10)->toDateString(),
                'nombre' => 30,
                'poids_moyen_g' => 18,
                'cause' => 'Stress thermique',
            ],
        );

        $oxygenSeries = [
            ['days' => 25, 'o2' => 6.4, 'temp' => 25.2, 'ph' => 7.1, 'obs' => '[DEMO] Relevé J-25'],
            ['days' => 18, 'o2' => 5.9, 'temp' => 26.0, 'ph' => 7.2, 'obs' => '[DEMO] Relevé J-18'],
            ['days' => 12, 'o2' => 5.2, 'temp' => 26.8, 'ph' => 7.3, 'obs' => '[DEMO] Relevé J-12'],
            ['days' => 7, 'o2' => 5.8, 'temp' => 26.5, 'ph' => 7.2, 'obs' => '[DEMO] Relevé nominal'],
            ['days' => 4, 'o2' => 3.4, 'temp' => 28.4, 'ph' => 7.4, 'obs' => '[DEMO] Baisse modérée'],
            ['days' => 2, 'o2' => 2.4, 'temp' => 29.1, 'ph' => 7.5, 'obs' => '[DEMO] Alerte oxygène critique'],
        ];

        $criticalSample = null;
        foreach ($oxygenSeries as $point) {
            $sample = PrelevementEau::query()->firstOrCreate(
                ['bassin_id' => $bassin->id, 'observations' => $point['obs']],
                [
                    'cycle_elevage_id' => $cycleActif->id,
                    'date_prelevement' => now()->subDays($point['days'])->setTime(7, 30),
                    'temperature_c' => $point['temp'],
                    'ph' => $point['ph'],
                    'oxygene_mg_l' => $point['o2'],
                    'transparence_cm' => 32,
                ],
            );
            if ($point['o2'] < 3) {
                $criticalSample = $sample;
            }
        }

        if ($criticalSample && $user->notifications()->count() === 0) {
            $user->notify(new OxygenCritiqueNotification([
                'prelevement_eau_id' => $criticalSample->id,
                'bassin_id' => $bassin->id,
                'cycle_elevage_id' => $cycleActif->id,
                'oxygene_mg_l' => 2.4,
                'message' => 'Alerte oxygène critique (2.4 mg/L) sur Bassin de démonstration.',
            ]));
        }

        Traitement::query()->firstOrCreate(
            ['bassin_id' => $bassin->id, 'observations' => '[DEMO] Aération et prévention'],
            [
                'cycle_elevage_id' => $cycleActif->id,
                'date_traitement' => now()->subDay()->toDateString(),
                'produit' => 'Aération renforcée + probiotique',
                'motif' => 'Correction suite à baisse d’oxygène dissous',
                'dose' => '10 g/m³',
                'quantite_appliquee' => '5 kg',
                'duree_jours' => 3,
                'avec_arret_recolte' => false,
                'responsable' => 'Responsable d’exploitation',
            ],
        );

        // 2. Second cycle actif (Carpe Royale dans Bac d'alevinage Nord)
        $cycleCarpe = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bacAlevinage->id, 'notes' => '[DEMO] Cycle actif Carpe Royale'],
            [
                'espece_id' => $carpe->id,
                'date_debut' => now()->subDays(28)->toDateString(),
                'date_fin' => null,
                'statut' => 'en_cours',
                'effectif_depart' => 500,
                'effectif_actuel' => 492,
                'poids_moyen_depart_g' => 4,
                'densite_alevins_m2' => 8.3,
            ],
        );

        DistributionAliment::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCarpe->id, 'observations' => '[DEMO] Distribution Carpe'],
            [
                'aliment_id' => $alimentDemarrage->id,
                'date_distribution' => now()->subDays(6)->toDateString(),
                'quantite_kg' => 8,
                'prix_unitaire_kg' => 3200,
                'montant_total' => 25600,
            ],
        );

        Mortalite::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCarpe->id, 'observations' => '[DEMO] Mortalité Carpe'],
            [
                'date_deces' => now()->subDays(12)->toDateString(),
                'nombre' => 8,
                'poids_moyen_g' => 10,
                'cause' => 'Acclimatation',
            ],
        );

        PrelevementEau::query()->firstOrCreate(
            ['bassin_id' => $bacAlevinage->id, 'observations' => '[DEMO] Relevé Bac Nord'],
            [
                'cycle_elevage_id' => $cycleCarpe->id,
                'date_prelevement' => now()->subDays(2)->setTime(9, 0),
                'temperature_c' => 23.4,
                'ph' => 7.1,
                'oxygene_mg_l' => 6.8,
                'transparence_cm' => 45,
            ],
        );

        // 3. Cycle actif avec une récolte partielle disponible à la vente
        $cycleVenteTest = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bassinVentes->id, 'notes' => '[DEMO] Cycle prêt pour test de vente'],
            [
                'espece_id' => $tilapia->id,
                'date_debut' => now()->subDays(45)->toDateString(),
                'date_fin' => null,
                'statut' => 'en_cours',
                'effectif_depart' => 250,
                'effectif_actuel' => 175,
                'poids_moyen_depart_g' => 5,
                'densite_alevins_m2' => 2.1,
            ],
        );

        Mortalite::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleVenteTest->id, 'observations' => '[DEMO] Mortalité avant récolte test vente'],
            [
                'date_deces' => now()->subDays(10)->toDateString(),
                'nombre' => 15,
                'poids_moyen_g' => 180,
                'cause' => 'Mortalité de démonstration',
            ],
        );

        Recolte::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleVenteTest->id, 'observations' => '[DEMO] Récolte disponible à vendre'],
            [
                'date_recolte' => now()->subDays(2)->toDateString(),
                'type' => 'partielle',
                'quantite_kg' => 18.5,
                'nombre_poissons' => 60,
                'poids_moyen_g' => 308.33,
                'prix_vente_unitaire_kg' => 9500,
            ],
        );

        // 3. Cycle clôturé complet #1 (Étang Sud : FCR, marge, traçabilité, ventes mois -1 et mois 0)
        $cycleCloture = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bassinHistorique->id, 'notes' => '[DEMO] Cycle clôturé complet'],
            [
                'espece_id' => $tilapia->id,
                'date_debut' => now()->subMonths(5)->toDateString(),
                'date_fin' => now()->subMonth()->toDateString(),
                'statut' => 'termine',
                'effectif_depart' => 800,
                'effectif_actuel' => 40,
                'poids_moyen_depart_g' => 10,
                'poids_moyen_fin_g' => 320,
                'densite_alevins_m2' => 2,
            ],
        );

        DistributionAliment::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'observations' => '[DEMO] Distribution cycle clôturé'],
            [
                'aliment_id' => $alimentCroissance->id,
                'date_distribution' => now()->subMonths(2)->toDateString(),
                'quantite_kg' => 320,
                'prix_unitaire_kg' => 2500,
                'montant_total' => 800000,
            ],
        );

        DepenseCycle::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'description' => '[DEMO] Achat alevins'],
            [
                'date_depense' => now()->subMonths(4)->toDateString(),
                'categorie' => 'alevins',
                'montant' => 160000,
            ],
        );

        DepenseCycle::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'description' => '[DEMO] Main-d’œuvre et pompage'],
            [
                'date_depense' => now()->subMonths(2)->toDateString(),
                'categorie' => 'main_oeuvre',
                'montant' => 120000,
            ],
        );

        DepenseCycle::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'description' => '[DEMO] Énergie pompage'],
            [
                'date_depense' => now()->subMonth()->toDateString(),
                'categorie' => 'energie',
                'montant' => 65000,
            ],
        );

        Mortalite::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'observations' => '[DEMO] Mortalité pesée cycle clôturé'],
            [
                'date_deces' => now()->subMonths(4)->toDateString(),
                'nombre' => 40,
                'poids_moyen_g' => 80,
                'cause' => 'Prédation aviaire',
            ],
        );

        $recolte = Recolte::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'observations' => '[DEMO] Récolte principale'],
            [
                'date_recolte' => now()->subMonth()->toDateString(),
                'type' => 'totale',
                'quantite_kg' => 235,
                'nombre_poissons' => 720,
                'poids_moyen_g' => 326.39,
                'prix_vente_unitaire_kg' => 9500,
            ],
        );

        Vente::query()->firstOrCreate(
            ['recolte_id' => $recolte->id, 'numero_facture' => 'FAC-DEMO-001'],
            [
                'date_vente' => now()->subMonth()->toDateString(),
                'client_nom' => 'Marché Central Antananarivo',
                'client_contact' => '+261 32 00 111 22',
                'quantite_kg' => 150,
                'prix_unitaire_kg' => 9500,
                'montant_total' => 1425000,
                'mode_paiement' => 'virement',
                'statut' => 'payee',
                'notes' => 'Premier lot vendu et réglé.',
            ],
        );

        Vente::query()->firstOrCreate(
            ['recolte_id' => $recolte->id, 'numero_facture' => 'FAC-DEMO-002'],
            [
                'date_vente' => now()->subDays(5)->toDateString(),
                'client_nom' => 'Hôtel Lac Ivato',
                'client_contact' => '+261 33 44 555 66',
                'quantite_kg' => 85,
                'prix_unitaire_kg' => 9800,
                'montant_total' => 833000,
                'mode_paiement' => 'cheque',
                'statut' => 'payee',
                'notes' => 'Second lot livré ce mois-ci.',
            ],
        );

        // 4. Cycle clôturé #2 (Vivier Est : ventes mois -3 pour enrichir le graphique 6 mois)
        $cycleVivier = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $vivierEst->id, 'notes' => '[DEMO] Cycle clôturé Vivier Est'],
            [
                'espece_id' => $tilapia->id,
                'date_debut' => now()->subMonths(5)->toDateString(),
                'date_fin' => now()->subMonths(3)->toDateString(),
                'statut' => 'termine',
                'effectif_depart' => 600,
                'effectif_actuel' => 20,
                'poids_moyen_depart_g' => 8,
                'poids_moyen_fin_g' => 290,
                'densite_alevins_m2' => 3.3,
            ],
        );

        DistributionAliment::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleVivier->id, 'observations' => '[DEMO] Distribution Vivier Est'],
            [
                'aliment_id' => $alimentCroissance->id,
                'date_distribution' => now()->subMonths(4)->toDateString(),
                'quantite_kg' => 190,
                'prix_unitaire_kg' => 2500,
                'montant_total' => 475000,
            ],
        );

        $recolteVivier = Recolte::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleVivier->id, 'observations' => '[DEMO] Récolte Vivier Est'],
            [
                'date_recolte' => now()->subMonths(3)->toDateString(),
                'type' => 'totale',
                'quantite_kg' => 165,
                'nombre_poissons' => 560,
                'poids_moyen_g' => 294.64,
                'prix_vente_unitaire_kg' => 9000,
            ],
        );

        Vente::query()->firstOrCreate(
            ['recolte_id' => $recolteVivier->id, 'numero_facture' => 'FAC-DEMO-003'],
            [
                'date_vente' => now()->subMonths(3)->toDateString(),
                'client_nom' => 'Grossiste Toamasina',
                'client_contact' => '+261 34 77 888 99',
                'quantite_kg' => 165,
                'prix_unitaire_kg' => 9000,
                'montant_total' => 1485000,
                'mode_paiement' => 'especes',
                'statut' => 'payee',
                'notes' => 'Vente clôturée Station Est.',
            ],
        );

        // Journal de stock initial pour l'écran Mouvements de stock
        if (! MouvementStock::query()->where('user_id', $user->id)->exists()) {
            MouvementStock::query()->create([
                'user_id' => $user->id,
                'aliment_id' => $alimentCroissance->id,
                'aliment_nom' => $alimentCroissance->nom,
                'type' => 'entree_initiale',
                'quantite_kg' => 200,
                'stock_avant' => 0,
                'stock_apres' => 200,
                'description' => '[DEMO] Réception stock initial Granulés croissance',
                'created_at' => now()->subMonths(2),
            ]);
            MouvementStock::query()->create([
                'user_id' => $user->id,
                'aliment_id' => $alimentCroissance->id,
                'aliment_nom' => $alimentCroissance->nom,
                'type' => 'distribution',
                'quantite_kg' => -55,
                'stock_avant' => 200,
                'stock_apres' => 145,
                'description' => '[DEMO] Distributions cumulées sur cycle actif',
                'created_at' => now()->subDays(5),
            ]);
        }
    }
}
