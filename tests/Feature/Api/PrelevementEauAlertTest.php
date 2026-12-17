<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\Exploitation;
use App\Models\PrelevementEau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PrelevementEauAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_water_samples_expose_critical_oxygen_alert_below_three_mg_per_litre(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();
        $critical = PrelevementEau::factory()->for($bassin)->create(['oxygene_mg_l' => 2.99]);
        $atThreshold = PrelevementEau::factory()->for($bassin)->create(['oxygene_mg_l' => 3]);
        $notMeasured = PrelevementEau::factory()->for($bassin)->create(['oxygene_mg_l' => null]);

        $this->getJson('/api/prelevements-eau/'.$critical->id)
            ->assertOk()
            ->assertJsonPath('alerte_qualite_eau', 'Oxygène critique : inférieur à 3 mg/L');
        $this->getJson('/api/prelevements-eau/'.$atThreshold->id)
            ->assertOk()
            ->assertJsonPath('alerte_qualite_eau', null);
        $this->getJson('/api/prelevements-eau/'.$notMeasured->id)
            ->assertOk()
            ->assertJsonPath('alerte_qualite_eau', null);

        $this->getJson('/api/prelevements-eau?bassin_id='.$bassin->id)
            ->assertOk()
            ->assertJsonPath('total', 3);

        $this->assertDatabaseHas('prelevement_eaux', ['id' => $critical->id]);
        $this->assertDatabaseHas('prelevement_eaux', ['id' => $atThreshold->id]);
        $this->assertDatabaseHas('prelevement_eaux', ['id' => $notMeasured->id]);
    }

    public function test_critical_oxygen_queues_a_private_notification_and_supports_read_state(): void
    {
        config(['queue.default' => 'database']);
        $user = User::factory()->create();
        $this->actingAs($user);
        $bassin = Bassin::factory()->for(Exploitation::factory()->for($user))->create();

        $response = $this->postJson('/api/prelevements-eau', [
            'bassin_id' => $bassin->id,
            'date_prelevement' => now()->toDateTimeString(),
            'oxygene_mg_l' => 2.5,
        ])->assertCreated();

        $this->assertDatabaseHas('jobs', ['queue' => 'notifications']);
        Artisan::call('queue:work', [
            '--once' => true,
            '--queue' => 'notifications,default',
            '--tries' => 1,
        ]);
        $this->assertDatabaseMissing('jobs', ['queue' => 'notifications']);

        $notification = $user->notifications()->firstOrFail();
        $this->assertSame('oxygene_critique', $notification->data['type']);
        $this->assertSame($response->json('id'), $notification->data['prelevement_id']);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('data.0.id', $notification->id);
        $this->postJson('/api/notifications/'.$notification->id.'/read')->assertOk()->assertJsonStructure(['read_at']);

        $this->actingAs(User::factory()->create())
            ->postJson('/api/notifications/'.$notification->id.'/read')
            ->assertNotFound();
    }
}
