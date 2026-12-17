<?php

namespace Tests\Feature\Api;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\MouvementStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockLedgerTest extends TestCase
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
        $this->cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create();
        $this->aliment = Aliment::factory()->for($exploitation)->create(['stock_actuel' => 20]);
    }

    public function test_distribution_create_update_and_delete_leave_append_only_stock_movements(): void
    {
        $created = $this->postJson('/api/distributions-aliment', [
            'cycle_elevage_id' => $this->cycle->id,
            'aliment_id' => $this->aliment->id,
            'date_distribution' => now()->toDateString(),
            'quantite_kg' => 2,
            'prix_unitaire_kg' => 3,
        ])->assertCreated();
        $distributionId = $created->json('id');

        $this->patchJson('/api/distributions-aliment/'.$distributionId, ['quantite_kg' => 3])->assertOk();
        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '17.00']);

        $this->deleteJson('/api/distributions-aliment/'.$distributionId)->assertNoContent();
        $this->assertDatabaseHas('aliments', ['id' => $this->aliment->id, 'stock_actuel' => '20.00']);
        $this->assertDatabaseCount('mouvements_stock', 3);
        $this->assertDatabaseHas('mouvements_stock', [
            'aliment_id' => $this->aliment->id,
            'type' => 'sortie',
            'quantite_kg' => '2.00',
            'stock_avant' => '20.00',
            'stock_apres' => '18.00',
            'reference_type' => 'distribution_aliment',
            'reference_id' => $distributionId,
        ]);
        $this->assertDatabaseHas('mouvements_stock', [
            'aliment_id' => $this->aliment->id,
            'type' => 'sortie',
            'quantite_kg' => '1.00',
            'stock_avant' => '18.00',
            'stock_apres' => '17.00',
        ]);
        $this->assertDatabaseHas('mouvements_stock', [
            'aliment_id' => $this->aliment->id,
            'type' => 'restitution',
            'quantite_kg' => '3.00',
            'stock_avant' => '17.00',
            'stock_apres' => '20.00',
        ]);

        $this->getJson('/api/mouvements-stock?per_page=10')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.type', 'restitution');

        $this->postJson('/api/mouvements-stock', [])->assertStatus(405);
        $this->deleteJson('/api/mouvements-stock/1')->assertNotFound();
    }

    public function test_manual_stock_edits_are_recorded_and_movements_are_user_scoped(): void
    {
        $this->patchJson('/api/aliments/'.$this->aliment->id, ['stock_actuel' => 25])->assertOk();
        $this->assertDatabaseHas('mouvements_stock', [
            'user_id' => $this->user->id,
            'aliment_id' => $this->aliment->id,
            'type' => 'ajustement',
            'stock_avant' => '20.00',
            'stock_apres' => '25.00',
        ]);

        $foreignUser = User::factory()->create();
        $foreignAliment = Aliment::factory()->for(Exploitation::factory()->for($foreignUser))->create();
        MouvementStock::query()->create([
            'user_id' => $foreignUser->id,
            'aliment_id' => $foreignAliment->id,
            'aliment_nom' => $foreignAliment->nom,
            'type' => 'entree',
            'quantite_kg' => 10,
            'stock_avant' => 0,
            'stock_apres' => 10,
            'description' => 'Mouvement étranger',
            'created_at' => now(),
        ]);

        $this->getJson('/api/mouvements-stock')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonMissing(['aliment_nom' => $foreignAliment->nom]);
    }
}
