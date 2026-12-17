<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\Exploitation;
use App\Models\PrelevementEau;
use App\Models\Traitement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarnetSanitaireTest extends TestCase
{
    use RefreshDatabase;

    public function test_carnet_combines_owned_samples_and_treatments_with_filters_and_pagination(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $ownBasin = Bassin::factory()->for(Exploitation::factory()->for($user))->create(['nom' => 'Bassin Alpha']);
        $anotherOwnBasin = Bassin::factory()->for(Exploitation::factory()->for($user))->create(['nom' => 'Bassin Beta']);
        $foreignBasin = Bassin::factory()->for(Exploitation::factory())->create(['nom' => 'Bassin Foreign']);

        PrelevementEau::factory()->for($ownBasin)->create([
            'date_prelevement' => now()->subDay(),
            'oxygene_mg_l' => 2.5,
            'observations' => 'Mesure matinale',
        ]);
        Traitement::factory()->for($ownBasin)->create([
            'date_traitement' => now()->toDateString(),
            'produit' => 'Produit Alpha',
            'motif' => 'Prévention sanitaire',
        ]);
        PrelevementEau::factory()->for($anotherOwnBasin)->create(['observations' => 'Autre bassin']);
        Traitement::factory()->for($foreignBasin)->create(['produit' => 'Traitement privé']);

        $this->getJson('/api/carnet-sanitaire?per_page=1')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.bassin_nom', 'Bassin Alpha');

        $this->getJson('/api/carnet-sanitaire?bassin_id='.$ownBasin->id)
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->getJson('/api/carnet-sanitaire?type=prelevement')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.type', 'prelevement');

        $this->getJson('/api/carnet-sanitaire?search=matinale')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.observations', 'Mesure matinale');

        $this->getJson('/api/carnet-sanitaire?type=invalide')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }
}
