<?php

namespace Tests\Feature\Api;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleEventDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_harvest_and_sale_dates_follow_cycle_and_harvest_chronology(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create([
            'date_debut' => now()->subDays(5)->toDateString(),
        ]);

        $harvest = Recolte::factory()->forCycle($cycle)->create([
            'date_recolte' => now()->subDays(2)->toDateString(),
            'quantite_kg' => 10,
        ]);
        $salePayload = [
            'recolte_id' => $harvest->id,
            'client_nom' => 'Client chronologie',
            'quantite_kg' => 2,
            'prix_unitaire_kg' => 10,
        ];

        $this->postJson('/api/ventes', $salePayload + ['date_vente' => now()->subDays(3)->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('date_vente');
        $this->postJson('/api/ventes', $salePayload + ['date_vente' => now()->addDay()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('date_vente');
        $this->postJson('/api/recoltes', [
            'cycle_elevage_id' => $cycle->id,
            'date_recolte' => now()->subDays(6)->toDateString(),
            'quantite_kg' => 3,
        ])->assertUnprocessable()->assertJsonValidationErrors('date_recolte');

        $this->postJson('/api/ventes', $salePayload + ['date_vente' => now()->toDateString()])
            ->assertCreated()
            ->assertJsonPath('montant_total', '20.00');
    }

    public function test_events_linked_to_a_closed_cycle_cannot_be_dated_after_its_closure(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->termine()->create([
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->subDay()->toDateString(),
        ]);

        $this->postJson('/api/recoltes', [
            'cycle_elevage_id' => $cycle->id,
            'date_recolte' => now()->toDateString(),
            'quantite_kg' => 3,
        ])->assertUnprocessable()->assertJsonValidationErrors('date_recolte');

        $this->postJson('/api/traitements', [
            'bassin_id' => $bassin->id,
            'cycle_elevage_id' => $cycle->id,
            'date_traitement' => now()->toDateString(),
            'produit' => 'Traitement test',
            'motif' => 'Validation de date',
        ])->assertUnprocessable()->assertJsonValidationErrors('date_traitement');

        $harvest = Recolte::factory()->forCycle($cycle)->create([
            'date_recolte' => now()->subDays(2)->toDateString(),
            'quantite_kg' => 5,
        ]);
        $this->postJson('/api/ventes', [
            'recolte_id' => $harvest->id,
            'date_vente' => now()->toDateString(),
            'client_nom' => 'Client après clôture',
            'quantite_kg' => 1,
            'prix_unitaire_kg' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors('date_vente');
    }

    public function test_recorded_operations_reject_future_dates(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $exploitation = Exploitation::factory()->for($user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create([
            'date_debut' => now()->subDays(3)->toDateString(),
        ]);
        $aliment = Aliment::factory()->for($exploitation)->create(['stock_actuel' => 20]);

        $this->postJson('/api/mortalites', [
            'cycle_elevage_id' => $cycle->id,
            'date_deces' => now()->addDay()->toDateString(),
            'nombre' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('date_deces');
        $this->postJson('/api/distributions-aliment', [
            'cycle_elevage_id' => $cycle->id,
            'aliment_id' => $aliment->id,
            'date_distribution' => now()->addDay()->toDateString(),
            'quantite_kg' => 1,
            'prix_unitaire_kg' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors('date_distribution');
        $this->postJson('/api/prelevements-eau', [
            'bassin_id' => $bassin->id,
            'date_prelevement' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('date_prelevement');
        $this->postJson('/api/traitements', [
            'bassin_id' => $bassin->id,
            'date_traitement' => now()->addDay()->toDateString(),
            'produit' => 'Traitement test',
            'motif' => 'Validation de date',
        ])->assertUnprocessable()->assertJsonValidationErrors('date_traitement');
    }
}
