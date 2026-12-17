<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VenteCapacityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Recolte $harvest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $cycle = CycleElevage::factory()
            ->for($bassin)
            ->for(Espece::factory()->create())
            ->create(['date_debut' => now()->subMonth()->toDateString()]);
        $this->harvest = Recolte::factory()->forCycle($cycle)->create([
            'date_recolte' => now()->subDay()->toDateString(),
            'quantite_kg' => 10,
        ]);

        $this->actingAs($this->user);
    }

    public function test_cumulative_sales_cannot_exceed_the_harvest_quantity(): void
    {
        $this->postJson('/api/ventes', $this->salePayload(6))
            ->assertCreated();

        $this->postJson('/api/ventes', $this->salePayload(4.01))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite_kg');

        $this->postJson('/api/ventes', $this->salePayload(4))
            ->assertCreated();
    }

    public function test_updating_a_sale_checks_the_remaining_harvest_quantity(): void
    {
        $sale = Vente::factory()->forRecolte($this->harvest)->create([
            'quantite_kg' => 8,
            'statut' => 'en_attente',
        ]);

        $this->patchJson("/api/ventes/{$sale->id}", ['quantite_kg' => 11])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite_kg');

        $this->patchJson("/api/ventes/{$sale->id}", ['quantite_kg' => 10])
            ->assertOk()
            ->assertJsonPath('quantite_kg', '10.00');
    }

    public function test_cancelled_sales_do_not_consume_harvest_quantity(): void
    {
        Vente::factory()->forRecolte($this->harvest)->create([
            'quantite_kg' => 8,
            'statut' => 'annulee',
        ]);

        $this->postJson('/api/ventes', $this->salePayload(10))
            ->assertCreated();
    }

    public function test_harvest_quantity_cannot_be_reduced_below_existing_sales(): void
    {
        Vente::factory()->forRecolte($this->harvest)->create([
            'quantite_kg' => 8,
            'statut' => 'payee',
        ]);

        $this->patchJson("/api/recoltes/{$this->harvest->id}", ['quantite_kg' => 7])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite_kg');

        $this->patchJson("/api/recoltes/{$this->harvest->id}", ['quantite_kg' => 8])
            ->assertOk()
            ->assertJsonPath('quantite_kg', '8.00');
    }

    /**
     * @return array<string, mixed>
     */
    private function salePayload(float $quantityKg): array
    {
        return [
            'recolte_id' => $this->harvest->id,
            'date_vente' => now()->toDateString(),
            'client_nom' => 'Client test',
            'quantite_kg' => $quantityKg,
            'prix_unitaire_kg' => 1000,
            'mode_paiement' => 'especes',
            'statut' => 'en_attente',
        ];
    }
}
