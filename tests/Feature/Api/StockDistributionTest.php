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
