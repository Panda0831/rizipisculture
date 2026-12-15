<?php

namespace Tests\Feature\Api;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleConsumptionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private CycleElevage $cycle;
    private Exploitation $exploitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($this->exploitation)->create();
        $this->cycle = CycleElevage::factory()
            ->for($bassin)
            ->for(Espece::factory()->create())
            ->create();
    }

    public function test_cycle_consumption_sums_quantities_costs_and_groups_by_feed(): void
    {
        $feedA = Aliment::factory()->for($this->exploitation)->create(['nom' => 'Aliment A']);
        $feedB = Aliment::factory()->for($this->exploitation)->create(['nom' => 'Aliment B']);

        DistributionAliment::factory()->for($this->cycle)->for($feedA)->create([
            'quantite_kg' => 2.5,
            'prix_unitaire_kg' => 8,
            'montant_total' => 20,
        ]);
        DistributionAliment::factory()->for($this->cycle)->for($feedA)->create([
            'quantite_kg' => 1.5,
            'prix_unitaire_kg' => 8,
            'montant_total' => 12,
        ]);
        DistributionAliment::factory()->for($this->cycle)->for($feedB)->create([
            'quantite_kg' => 3,
            'prix_unitaire_kg' => 5,
            'montant_total' => 15,
        ]);

        $this->getJson("/api/cycles-elevage/{$this->cycle->id}/consommation")
            ->assertOk()
            ->assertJsonPath('cycle_id', $this->cycle->id)
            ->assertJsonPath('nombre_distributions', 3)
            ->assertJsonPath('quantite_totale_kg', 7)
            ->assertJsonPath('montant_total', 47)
            ->assertJsonPath('aliments.0.aliment_nom', 'Aliment A')
            ->assertJsonPath('aliments.0.nombre_distributions', 2)
            ->assertJsonPath('aliments.0.quantite_totale_kg', 4)
            ->assertJsonPath('aliments.1.aliment_nom', 'Aliment B');
    }

    public function test_user_cannot_read_consumption_for_another_users_cycle(): void
    {
        $otherUser = User::factory()->create();
        $otherExploitation = Exploitation::factory()->for($otherUser)->create();
        $otherBassin = Bassin::factory()->for($otherExploitation)->create();
        $otherCycle = CycleElevage::factory()
            ->for($otherBassin)
            ->for(Espece::factory()->create())
            ->create();

        $this->getJson("/api/cycles-elevage/{$otherCycle->id}/consommation")->assertNotFound();
    }
}
