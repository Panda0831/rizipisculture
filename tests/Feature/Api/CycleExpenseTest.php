<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_cycle_expenses_support_owned_crud_and_reject_foreign_cycles(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($user)))
            ->for(Espece::factory()->create())
            ->create();

        $payload = [
            'cycle_elevage_id' => $cycle->id,
            'date_depense' => now()->toDateString(),
            'categorie' => 'energie',
            'description' => 'Électricité du bassin',
            'montant' => 1250.50,
        ];
        $expense = $this->postJson('/api/depenses-cycle', $payload)->assertCreated()
            ->assertJsonPath('montant', '1250.50');

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->for(Espece::factory()->create())
            ->create();
        $this->postJson('/api/depenses-cycle', array_replace($payload, [
            'cycle_elevage_id' => $foreignCycle->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('cycle_elevage_id');

        DepenseCycle::factory()->forCycle($foreignCycle)->create();
        $this->getJson('/api/depenses-cycle')->assertOk()->assertJsonPath('total', 1);
        $this->patchJson('/api/depenses-cycle/'.$expense->json('id'), ['montant' => 1500])
            ->assertOk()->assertJsonPath('montant', '1500.00');
        $this->assertDatabaseHas('cycle_depenses', ['id' => $expense->json('id'), 'montant' => 1500]);
        $this->deleteJson('/api/depenses-cycle/'.$expense->json('id'))->assertNoContent();
    }
}
