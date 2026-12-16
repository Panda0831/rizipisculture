<?php

namespace Tests\Feature;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_a_reusable_demo_and_is_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->assertSame(1, Exploitation::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, Bassin::query()->count());
        $this->assertSame(1, Espece::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, Aliment::query()->count());
        $this->assertSame(1, CycleElevage::query()->count());
        $this->assertSame('en_cours', CycleElevage::query()->firstOrFail()->statut);
    }
}
