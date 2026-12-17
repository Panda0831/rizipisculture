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

class CycleReportCsvTest extends TestCase
{
    use RefreshDatabase;

    public function test_cycle_csv_export_contains_the_owned_cycle_activity_and_hides_foreign_cycles(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create(['nom' => 'Bassin Rapport']);
        $espece = Espece::factory()->create(['nom_commun' => 'Tilapia Rapport']);
        $cycle = CycleElevage::factory()->for($bassin)->for($espece)->create(['effectif_depart' => 250]);
        DistributionAliment::factory()->forCycle($cycle)->create(['observations' => 'Ration du matin']);
        DepenseCycle::factory()->forCycle($cycle)->create([
            'categorie' => 'energie',
            'description' => 'Pompe électrique',
            'montant' => 3500,
        ]);
        $harvest = Recolte::factory()->forCycle($cycle)->create();
        Vente::factory()->forRecolte($harvest)->create(['numero_facture' => 'FAC-RAPPORT-7']);

        $response = $this->get('/api/cycles-elevage/'.$cycle->id.'/rapport.csv')
            ->assertOk()
            ->assertDownload('rapport-cycle-'.$cycle->id.'.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Tilapia Rapport', $csv);
        $this->assertStringContainsString('Ration du matin', $csv);
        $this->assertStringContainsString('Pompe électrique', $csv);
        $this->assertStringContainsString('FAC-RAPPORT-7', $csv);

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->for(Espece::factory()->create())
            ->create();

        $this->getJson('/api/cycles-elevage/'.$foreignCycle->id.'/rapport.csv')->assertNotFound();
    }
}
