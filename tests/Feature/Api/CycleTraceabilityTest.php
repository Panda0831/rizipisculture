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

class CycleTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_cycle_traceability_connects_stocking_harvests_and_sales_and_is_owner_scoped(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create(['nom' => 'Bassin Traçable']);
        $espece = Espece::factory()->create(['nom_commun' => 'Tilapia']);
        $cycle = CycleElevage::factory()->for($bassin)->for($espece)->create([
            'date_debut' => now()->subMonth()->toDateString(),
            'effectif_depart' => 500,
        ]);
        $harvest = Recolte::factory()->forCycle($cycle)->create([
            'date_recolte' => now()->subDay()->toDateString(),
            'quantite_kg' => 20,
            'nombre_poissons' => 100,
        ]);
        Vente::factory()->forRecolte($harvest)->create([
            'client_nom' => 'Client Démo',
            'quantite_kg' => 8,
            'montant_total' => 24000,
            'numero_facture' => 'FAC-001',
        ]);

        $this->getJson('/api/cycles-elevage/'.$cycle->id.'/tracabilite')
            ->assertOk()
            ->assertJsonPath('effectif_depart', 500)
            ->assertJsonPath('bassin', 'Bassin Traçable')
            ->assertJsonPath('espece', 'Tilapia')
            ->assertJsonPath('recoltes.0.id', $harvest->id)
            ->assertJsonPath('recoltes.0.ventes.0.client_nom', 'Client Démo')
            ->assertJsonPath('recoltes.0.ventes.0.numero_facture', 'FAC-001');

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->for(Espece::factory()->create())
            ->create();

        $this->getJson('/api/cycles-elevage/'.$foreignCycle->id.'/tracabilite')->assertNotFound();
    }
}
