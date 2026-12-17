<?php

namespace Tests\Feature;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\DistributionAliment;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\PrelevementEau;
use App\Models\Recolte;
use App\Models\User;
use App\Models\Vente;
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

        $this->assertSame(2, Exploitation::query()->where('user_id', $user->id)->count());
        $this->assertSame(3, Bassin::query()->count());
        $this->assertSame(1, Espece::query()->where('user_id', $user->id)->count());
        $this->assertSame(2, Aliment::query()->count());
        $this->assertSame(2, CycleElevage::query()->count());
        $this->assertSame(1, CycleElevage::query()->where('statut', 'en_cours')->count());
        $this->assertSame(1, CycleElevage::query()->where('statut', 'termine')->count());
        $this->assertSame(2, DistributionAliment::query()->count());
        $this->assertSame(2, DepenseCycle::query()->count());
        $this->assertSame(2, PrelevementEau::query()->count());
        $this->assertSame(1, Recolte::query()->count());
        $this->assertSame(1, Vente::query()->where('statut', 'payee')->count());
    }
}
