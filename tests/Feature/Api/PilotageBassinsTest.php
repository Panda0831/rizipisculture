<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\Exploitation;
use App\Models\PrelevementEau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PilotageBassinsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pilotage_bassins_isolates_farms_and_hides_finances_from_agents(): void
    {
        $owner = User::factory()->create();
        $farm = Exploitation::factory()->for($owner)->create(['nom' => 'Ferme A']);
        $basin = Bassin::factory()->for($farm)->create(['nom' => 'Bassin Alpha']);
        $cycle = CycleElevage::factory()->for($basin)->create(['statut' => 'en_cours']);
        DistributionAliment::factory()->forCycle($cycle)->create(['montant_total' => 250]);
        PrelevementEau::factory()->for($basin)->create([
            'cycle_elevage_id' => $cycle->id,
            'oxygene_mg_l' => 2.5,
        ]);

        $foreignFarm = Exploitation::factory()->create();
        Bassin::factory()->for($foreignFarm)->create(['nom' => 'Bassin Étranger']);

        $this->actingAs($owner)->getJson('/api/pilotage-bassins')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nom', 'Bassin Alpha')
            ->assertJsonPath('data.0.dernier_prelevement.alerte_critique', true)
            ->assertJsonPath('data.0.cycle_actif.couts_engages', 250);

        $agent = User::factory()->create(['role' => User::ROLE_AGENT, 'exploitation_id' => $farm->id]);
        $agentResponse = $this->actingAs($agent)->getJson('/api/pilotage-bassins')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.cycle_actif.id', $cycle->id);

        $this->assertArrayNotHasKey('couts_engages', $agentResponse->json('data.0.cycle_actif'));
    }
}
