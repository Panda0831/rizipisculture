<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\Recolte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleEffectifTest extends TestCase
{
    use RefreshDatabase;

    private CycleElevage $cycle;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->actingAs($user);
        $exploitation = Exploitation::factory()->for($user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $this->cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create([
            'effectif_depart' => 100,
            'effectif_actuel' => 100,
        ]);
    }

    public function test_mortalite_create_update_and_delete_recalculate_current_count(): void
    {
        $payload = ['cycle_elevage_id' => $this->cycle->id, 'date_deces' => now()->toDateString(), 'nombre' => 7];
        $created = $this->postJson('/api/mortalites', $payload)->assertCreated();
        $this->assertDatabaseHas('cycle_elevages', ['id' => $this->cycle->id, 'effectif_actuel' => 93]);

        $id = $created->json('id');
        $this->patchJson("/api/mortalites/{$id}", ['nombre' => 4])->assertOk();
        $this->assertDatabaseHas('cycle_elevages', ['id' => $this->cycle->id, 'effectif_actuel' => 96]);

        $this->deleteJson("/api/mortalites/{$id}")->assertNoContent();
        $this->assertDatabaseHas('cycle_elevages', ['id' => $this->cycle->id, 'effectif_actuel' => 100]);
    }

    public function test_harvested_fish_reduce_count_and_excess_mortality_is_rejected(): void
    {
        Recolte::factory()->for($this->cycle)->create(['nombre_poissons' => 12]);
        $this->postJson('/api/mortalites', [
            'cycle_elevage_id' => $this->cycle->id,
            'date_deces' => now()->toDateString(),
            'nombre' => 8,
        ])->assertCreated();

        $this->assertDatabaseHas('cycle_elevages', ['id' => $this->cycle->id, 'effectif_actuel' => 80]);
        $this->postJson('/api/mortalites', [
            'cycle_elevage_id' => $this->cycle->id,
            'date_deces' => now()->toDateString(),
            'nombre' => 81,
        ])->assertUnprocessable()->assertJsonValidationErrors('nombre');
    }

    public function test_cycle_history_can_be_filtered_by_basin_or_exploitation(): void
    {
        $exploitation = $this->cycle->bassin->exploitation;
        CycleElevage::factory()->for($this->cycle->bassin)->for(Espece::factory()->create())->termine()->create();
        $otherBassin = Bassin::factory()->for($exploitation)->create();
        CycleElevage::factory()->for($otherBassin)->for(Espece::factory()->create())->create();

        $this->getJson('/api/cycles-elevage?bassin_id='.$this->cycle->bassin_id)
            ->assertOk()
            ->assertJsonPath('total', 2);
        $this->getJson('/api/cycles-elevage?exploitation_id='.$exploitation->id)
            ->assertOk()
            ->assertJsonPath('total', 3);
    }
}
