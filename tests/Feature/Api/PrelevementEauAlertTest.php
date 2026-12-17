<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\Exploitation;
use App\Models\PrelevementEau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrelevementEauAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_water_samples_expose_critical_oxygen_alert_below_three_mg_per_litre(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $critical = PrelevementEau::factory()->for($bassin)->create(['oxygene_mg_l' => 2.99]);
        $atThreshold = PrelevementEau::factory()->for($bassin)->create(['oxygene_mg_l' => 3]);
        $notMeasured = PrelevementEau::factory()->for($bassin)->create(['oxygene_mg_l' => null]);

        $this->getJson('/api/prelevements-eau/'.$critical->id)
            ->assertOk()
            ->assertJsonPath('alerte_qualite_eau', 'Oxygène critique : inférieur à 3 mg/L');
        $this->getJson('/api/prelevements-eau/'.$atThreshold->id)
            ->assertOk()
            ->assertJsonPath('alerte_qualite_eau', null);
        $this->getJson('/api/prelevements-eau/'.$notMeasured->id)
            ->assertOk()
            ->assertJsonPath('alerte_qualite_eau', null);

        $this->getJson('/api/prelevements-eau?bassin_id='.$bassin->id)
            ->assertOk()
            ->assertJsonPath('total', 3);

        $this->assertDatabaseHas('prelevement_eaux', ['id' => $critical->id]);
        $this->assertDatabaseHas('prelevement_eaux', ['id' => $atThreshold->id]);
        $this->assertDatabaseHas('prelevement_eaux', ['id' => $notMeasured->id]);
    }
}
