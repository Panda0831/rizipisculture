<?php

namespace Tests\Feature\Api;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aggregates_only_the_authenticated_users_business_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $exploitation = Exploitation::factory()->for($user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create([
            'statut' => 'en_cours',
            'effectif_depart' => 150,
            'effectif_actuel' => 120,
        ]);
        Aliment::factory()->for($exploitation)->create(['stock_actuel' => 5, 'stock_minimum' => 10]);
        Aliment::factory()->for($exploitation)->create(['stock_actuel' => 50, 'stock_minimum' => 10]);

        $harvest = Recolte::factory()->forCycle($cycle)->create();
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'payee', 'montant_total' => 12500.50]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'en_attente', 'montant_total' => 4000]);

        $foreignUser = User::factory()->create();
        $foreignExploitation = Exploitation::factory()->for($foreignUser)->create();
        $foreignBassin = Bassin::factory()->for($foreignExploitation)->create();
        $foreignCycle = CycleElevage::factory()->for($foreignBassin)->for(Espece::factory()->create())->create([
            'statut' => 'en_cours',
            'effectif_depart' => 500,
            'effectif_actuel' => 500,
        ]);
        Aliment::factory()->for($foreignExploitation)->create(['stock_actuel' => 0, 'stock_minimum' => 50]);
        $foreignHarvest = Recolte::factory()->forCycle($foreignCycle)->create();
        Vente::factory()->forRecolte($foreignHarvest)->create(['statut' => 'payee', 'montant_total' => 90000]);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('exploitations', 1)
            ->assertJsonPath('bassins', 1)
            ->assertJsonPath('cycles_en_cours', 1)
            ->assertJsonPath('poissons_en_elevage', 120)
            ->assertJsonPath('aliments_sous_seuil', 1);

        $this->assertEquals(12500.5, $this->getJson('/api/dashboard')->json('ventes_payees'));
    }

    public function test_dashboard_cache_is_cleared_after_a_business_resource_is_created(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/dashboard')->assertJsonPath('exploitations', 0);
        $this->postJson('/api/exploitations', ['nom' => 'Nouvelle exploitation'])->assertCreated();
        $this->getJson('/api/dashboard')->assertJsonPath('exploitations', 1);
    }
}
