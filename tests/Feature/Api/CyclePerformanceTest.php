<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CyclePerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mortality_rate_uses_declared_deaths_over_initial_fish_count_and_is_owner_scoped(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($user)))
            ->for(Espece::factory()->create())
            ->create(['effectif_depart' => 200]);
        Mortalite::factory()->forCycle($cycle)->create(['nombre' => 15]);
        Mortalite::factory()->forCycle($cycle)->create(['nombre' => 5]);

        $this->getJson('/api/cycles-elevage/'.$cycle->id.'/performance')
            ->assertOk()
            ->assertJsonPath('effectif_depart', 200)
            ->assertJsonPath('mortalites_declarees', 20)
            ->assertJsonPath('taux_mortalite_pourcent', 10);

        $foreignUser = User::factory()->create();
        $foreignCycle = CycleElevage::factory()
            ->for(Bassin::factory()->for(Exploitation::factory()->for($foreignUser)))
            ->for(Espece::factory()->create())
            ->create();
        $this->getJson('/api/cycles-elevage/'.$foreignCycle->id.'/performance')->assertNotFound();
    }
}
