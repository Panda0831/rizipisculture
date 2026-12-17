<?php

namespace Tests\Feature;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\DistributionAliment;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\MouvementStock;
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
        $this->assertSame(4, Bassin::query()->count());
        $this->assertSame(2, Espece::query()->where('user_id', $user->id)->count());
        $this->assertSame(3, Aliment::query()->count());
        $this->assertSame(4, CycleElevage::query()->count());
        $this->assertSame(2, CycleElevage::query()->where('statut', 'en_cours')->count());
        $this->assertSame(2, CycleElevage::query()->where('statut', 'termine')->count());
        $this->assertSame(5, DistributionAliment::query()->count());
        $this->assertSame(4, DepenseCycle::query()->count());
        $this->assertSame(7, PrelevementEau::query()->count());
        $this->assertSame(2, Recolte::query()->count());
        $this->assertSame(3, Vente::query()->where('statut', 'payee')->count());
        $this->assertSame(2, MouvementStock::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'agent@example.com', 'role' => User::ROLE_AGENT]);
    }
}
