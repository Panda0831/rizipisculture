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
use App\Models\PrelevementEau;
use App\Models\Recolte;
use App\Models\Traitement;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Database\Seeder;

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

        Bassin::query()->firstOrCreate(
            ['exploitation_id' => $annexe->id, 'nom' => 'Vivier Est'],
            [
                'type' => 'vivier',
                'superficie_m2' => 180,
                'profondeur_m' => 1.2,
                'capacite_m3' => 216,
                'surface_eau_m2' => 180,
                'actif' => true,
                'observations' => 'Vivier de grossissement prêt pour un nouveau cycle.',
            ],
        );

        $espece = Espece::query()->firstOrCreate(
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

        $aliment = Aliment::query()->firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Granulés croissance (démo)'],
            [
                'type' => 'Granulés',
                'proteines_pourcent' => 30,
                'prix_unitaire' => 2500,
                'unite' => 'kg',
                'stock_actuel' => 120,
                'stock_minimum' => 25,
            ],
        );

        Aliment::query()->firstOrCreate(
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

        $cycleActif = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bassin->id, 'notes' => '[DEMO] Cycle de démonstration'],
            [
                'espece_id' => $espece->id,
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
                'aliment_id' => $aliment->id,
                'date_distribution' => now()->subDays(12)->toDateString(),
                'quantite_kg' => 15,
                'prix_unitaire_kg' => 2500,
                'montant_total' => 37500,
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

        PrelevementEau::query()->firstOrCreate(
            ['bassin_id' => $bassin->id, 'observations' => '[DEMO] Relevé nominal'],
            [
                'cycle_elevage_id' => $cycleActif->id,
                'date_prelevement' => now()->subDays(7)->setTime(8, 30),
                'temperature_c' => 26.5,
                'ph' => 7.2,
                'oxygene_mg_l' => 5.8,
                'transparence_cm' => 35,
            ],
        );

        PrelevementEau::query()->firstOrCreate(
            ['bassin_id' => $bassin->id, 'observations' => '[DEMO] Alerte oxygène critique'],
            [
                'cycle_elevage_id' => $cycleActif->id,
                'date_prelevement' => now()->subDays(2)->setTime(6, 15),
                'temperature_c' => 29.1,
                'ph' => 7.5,
                'oxygene_mg_l' => 2.4,
                'transparence_cm' => 25,
            ],
        );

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

        $cycleCloture = CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bassinHistorique->id, 'notes' => '[DEMO] Cycle clôturé complet'],
            [
                'espece_id' => $espece->id,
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
                'aliment_id' => $aliment->id,
                'date_distribution' => now()->subMonths(3)->toDateString(),
                'quantite_kg' => 320,
                'prix_unitaire_kg' => 2500,
                'montant_total' => 800000,
            ],
        );

        DepenseCycle::query()->firstOrCreate(
            ['cycle_elevage_id' => $cycleCloture->id, 'description' => '[DEMO] Achat alevins'],
            [
                'date_depense' => now()->subMonths(5)->toDateString(),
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
                'quantite_kg' => 235,
                'prix_unitaire_kg' => 9500,
                'montant_total' => 2232500,
                'mode_paiement' => 'virement',
                'statut' => 'payee',
                'notes' => 'Vente intégrale du lot de démonstration.',
            ],
        );
    }
}
