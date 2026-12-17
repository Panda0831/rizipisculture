<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cycle_margin_uses_paid_sales_and_historized_feed_costs_only(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create();
        DistributionAliment::factory()->forCycle($cycle)->create(['montant_total' => 750.25]);
        $harvest = Recolte::factory()->forCycle($cycle)->create();
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'payee', 'montant_total' => 2500]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'en_attente', 'montant_total' => 1000]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'annulee', 'montant_total' => 300]);

        $this->getJson('/api/cycles-elevage/'.$cycle->id.'/finance')
            ->assertOk()
            ->assertJsonPath('cycle_id', $cycle->id)
            ->assertJsonPath('revenus_encaisses', 2500)
            ->assertJsonPath('depenses_alimentaires', 750.25)
            ->assertJsonPath('marge_sur_aliments', 1749.75);

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->for(Espece::factory()->create())
            ->create();

        $this->getJson('/api/cycles-elevage/'.$foreignCycle->id.'/finance')->assertNotFound();
    }
}
