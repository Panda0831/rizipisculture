<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Bassin $bassin;

    private Espece $espece;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $this->actingAs($user);
        $this->bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $this->espece = Espece::factory()->create();
    }

    public function test_cycle_creation_owns_its_initial_status_and_rejects_future_start_dates(): void
    {
        $payload = [
            'bassin_id' => $this->bassin->id,
            'espece_id' => $this->espece->id,
            'date_debut' => now()->addDay()->toDateString(),
            'effectif_depart' => 100,
        ];

        $this->postJson('/api/cycles-elevage', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_debut');

        $payload['date_debut'] = now()->toDateString();
        $this->postJson('/api/cycles-elevage', $payload + ['statut' => 'termine'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('statut');

        $cycle = $this->postJson('/api/cycles-elevage', $payload)->assertCreated()
            ->assertJsonPath('statut', 'en_cours')
            ->assertJsonPath('effectif_actuel', 100)
            ->assertJsonPath('date_fin', null);

        $this->assertDatabaseHas('cycle_elevages', [
            'id' => $cycle->json('id'),
            'statut' => 'en_cours',
            'effectif_depart' => 100,
            'effectif_actuel' => 100,
            'date_fin' => null,
        ]);
    }

    public function test_cycle_start_configuration_cannot_be_changed_after_creation(): void
    {
        $cycle = CycleElevage::factory()->for($this->bassin)->for($this->espece)->create();

        $this->patchJson('/api/cycles-elevage/'.$cycle->id, [
            'effectif_depart' => 50,
            'effectif_actuel' => 50,
        ])->assertUnprocessable()->assertJsonValidationErrors(['effectif_depart', 'effectif_actuel']);

        $this->assertDatabaseHas('cycle_elevages', [
            'id' => $cycle->id,
            'effectif_depart' => $cycle->effectif_depart,
            'effectif_actuel' => $cycle->effectif_actuel,
        ]);
    }

    public function test_closing_cycle_validates_dates_and_preserves_calculated_count(): void
    {
        $cycle = CycleElevage::factory()->for($this->bassin)->for($this->espece)->create([
            'date_debut' => now()->subDays(3)->toDateString(),
            'effectif_depart' => 100,
            'effectif_actuel' => 92,
        ]);

        $this->postJson('/api/cycles-elevage/'.$cycle->id.'/fermer', [
            'date_fin' => now()->subDays(4)->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('date_fin');

        $this->postJson('/api/cycles-elevage/'.$cycle->id.'/fermer', [
            'date_fin' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('date_fin');

        $this->postJson('/api/cycles-elevage/'.$cycle->id.'/fermer', [
            'date_fin' => now()->toDateString(),
            'effectif_actuel' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('effectif_actuel');

        $this->postJson('/api/cycles-elevage/'.$cycle->id.'/fermer', [
            'date_fin' => now()->toDateString(),
        ])->assertOk()
            ->assertJsonPath('statut', 'termine')
            ->assertJsonPath('effectif_actuel', 92);

        $this->postJson('/api/cycles-elevage/'.$cycle->id.'/fermer', [
            'date_fin' => now()->toDateString(),
        ])->assertUnprocessable();
    }
}
