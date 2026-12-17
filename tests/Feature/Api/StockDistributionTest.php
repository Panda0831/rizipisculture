<?php

namespace Tests\Feature\Api;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockDistributionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Aliment $aliment;

    private CycleElevage $cycle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $this->cycle = CycleElevage::factory()
            ->for($bassin)
            ->for(Espece::factory()->create())
            ->create();
        $this->aliment = Aliment::factory()->for($exploitation)->create(['stock_actuel' => 10]);
    }

    public function test_creating_distribution_decrements_stock_and_deleting_it_restores_stock(): void
    {
        $created = $this->postJson('/api/distributions-aliment', $this->distributionPayload(3.5))
            ->assertCreated()
            ->assertJsonPath('montant_total', '28.00');

        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '6.50']);

        $this->deleteJson('/api/distributions-aliment/'.$created->json('id'))->assertNoContent();

        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '10.00']);
    }

    public function test_restocking_adds_to_inventory_and_records_an_incoming_stock_movement(): void
    {
        $this->postJson('/api/aliments/'.$this->aliment->id.'/restock', [
            'quantite_kg' => 5,
            'description' => 'Livraison fournisseur',
        ])
            ->assertOk()
            ->assertJsonPath('stock_actuel', '15.00');

        $this->assertDatabaseHas('mouvements_stock', [
            'aliment_id' => $this->aliment->id,
            'type' => 'entree',
            'quantite_kg' => '5.00',
            'stock_avant' => '10.00',
            'stock_apres' => '15.00',
            'reference_type' => 'restock_aliment',
            'reference_id' => $this->aliment->id,
            'description' => 'Réapprovisionnement : Livraison fournisseur',
        ]);
    }

    public function test_restocking_rejects_non_positive_quantities_without_changing_stock(): void
    {
        $this->postJson('/api/aliments/'.$this->aliment->id.'/restock', ['quantite_kg' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite_kg');

        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '10.00']);
        $this->assertDatabaseCount('mouvements_stock', 0);
    }

    public function test_agents_cannot_restock_feed(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->postJson('/api/aliments/'.$this->aliment->id.'/restock', ['quantite_kg' => 5])
            ->assertForbidden();

        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '10.00']);
    }

    public function test_updating_distribution_adjusts_stock_by_the_quantity_difference(): void
    {
        $distribution = $this->postJson('/api/distributions-aliment', $this->distributionPayload(4))
            ->assertCreated();

        $this->patchJson('/api/distributions-aliment/'.$distribution->json('id'), ['quantite_kg' => 2])
            ->assertOk()
            ->assertJsonPath('quantite_kg', '2.00');

        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '8.00']);
    }

    public function test_insufficient_stock_rejects_distribution_without_changing_either_record(): void
    {
        $this->aliment->update(['stock_actuel' => 2]);

        $this->postJson('/api/distributions-aliment', $this->distributionPayload(3))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite_kg');

        $this->assertDatabaseCount('distribution_aliments', 0);
        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '2.00']);
    }

    public function test_updating_distribution_cannot_make_stock_negative(): void
    {
        $distribution = $this->postJson('/api/distributions-aliment', $this->distributionPayload(4))
            ->assertCreated();

        $this->patchJson('/api/distributions-aliment/'.$distribution->json('id'), ['quantite_kg' => 11])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite_kg');

        $this->assertDatabaseHas('distribution_aliments', [
            'id' => $distribution->json('id'),
            'quantite_kg' => '4.00',
        ]);
        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '6.00']);
    }

    /** @return array<string, mixed> */
    private function distributionPayload(float $quantity): array
    {
        return [
            'cycle_elevage_id' => $this->cycle->id,
            'aliment_id' => $this->aliment->id,
            'date_distribution' => now()->toDateString(),
            'quantite_kg' => $quantity,
            'prix_unitaire_kg' => 8,
        ];
    }
}
