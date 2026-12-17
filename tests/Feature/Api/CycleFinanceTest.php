<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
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

    public function test_financial_summary_includes_other_costs_and_cost_per_harvested_kilo(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create();
        DistributionAliment::factory()->forCycle($cycle)->create(['montant_total' => 750.25]);
        DepenseCycle::factory()->forCycle($cycle)->create(['categorie' => 'energie', 'montant' => 250]);
        $harvest = Recolte::factory()->forCycle($cycle)->create(['quantite_kg' => 100]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'payee', 'montant_total' => 2500]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'en_attente', 'montant_total' => 1000]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'annulee', 'montant_total' => 300]);

        $this->getJson('/api/cycles-elevage/'.$cycle->id.'/finance')
            ->assertOk()
            ->assertJsonPath('cycle_id', $cycle->id)
            ->assertJsonPath('revenus_encaisses', 2500)
            ->assertJsonPath('depenses_alimentaires', 750.25)
            ->assertJsonPath('autres_depenses', 250)
            ->assertJsonPath('depenses_enregistrees', 1000.25)
            ->assertJsonPath('marge_enregistree', 1499.75)
            ->assertJsonPath('kilos_recoltes', 100)
            ->assertJsonPath('cout_enregistre_par_kg_recolte', 10);

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->for(Espece::factory()->create())
            ->create();

        $this->getJson('/api/cycles-elevage/'.$foreignCycle->id.'/finance')->assertNotFound();
    }
}
