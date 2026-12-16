<?php

namespace Database\Seeders;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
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
                'description' => 'Exploitation de démonstration pour découvrir les principaux écrans.',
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
                'observations' => 'Bassin de démonstration.',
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

        Aliment::query()->firstOrCreate(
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

        CycleElevage::query()->firstOrCreate(
            ['bassin_id' => $bassin->id, 'notes' => '[DEMO] Cycle de démonstration'],
            [
                'espece_id' => $espece->id,
                'date_debut' => now()->subMonths(2)->toDateString(),
                'date_fin' => null,
                'statut' => 'en_cours',
                'effectif_depart' => 1000,
                'effectif_actuel' => 1000,
                'poids_moyen_depart_g' => 5,
                'densite_alevins_m2' => 2,
            ],
        );
    }
}
