<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\Recolte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleFcrTest extends TestCase
{
    use RefreshDatabase;

    public function test_fcr_uses_feed_and_total_biomass_gain_for_a_closed_cycle(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $cycle = CycleElevage::factory()->for($bassin)->termine()->create([
            'effectif_depart' => 100,
            'effectif_actuel' => 10,
            'poids_moyen_depart_g' => 10,
            'poids_moyen_fin_g' => 100,
        ]);

        DistributionAliment::factory()->forCycle($cycle)->create(['quantite_kg' => 40.4]);
        Mortalite::factory()->forCycle($cycle)->create(['nombre' => 10, 'poids_moyen_g' => 20]);
        Recolte::factory()->forCycle($cycle)->create(['quantite_kg' => 20, 'nombre_poissons' => 80]);

        $this->getJson('/api/cycles-elevage/'.$cycle->id.'/fcr')
            ->assertOk()
            ->assertJsonPath('disponible', true)
            ->assertJsonPath('fcr', 2)
            ->assertJsonPath('aliment_distribue_kg', 40.4)
            ->assertJsonPath('gain_biomasse_kg', 20.2)
            ->assertJsonPath('biomasse_mortalites_kg', 0.2)
            ->assertJsonPath('biomasse_finale_kg', 1);
    }

    public function test_fcr_is_unavailable_if_required_weight_is_missing_and_is_owner_scoped(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $cycle = CycleElevage::factory()->for($bassin)->termine()->create([
            'effectif_depart' => 100,
            'effectif_actuel' => 10,
            'poids_moyen_fin_g' => null,
        ]);

        $this->getJson('/api/cycles-elevage/'.$cycle->id.'/fcr')
            ->assertOk()
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('fcr', null)
            ->assertJsonPath('raisons_indisponibilite.0', 'Le poids moyen final des poissons restants manque.');

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->termine()
            ->create();
        $this->getJson('/api/cycles-elevage/'.$foreignCycle->id.'/fcr')->assertNotFound();
    }
}
