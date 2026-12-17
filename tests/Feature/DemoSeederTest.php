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
        $this->assertSame(5, Bassin::query()->count());
        $this->assertSame(2, Espece::query()->where('user_id', $user->id)->count());
        $this->assertSame(3, Aliment::query()->count());
        $this->assertSame(5, CycleElevage::query()->count());
        $this->assertSame(3, CycleElevage::query()->where('statut', 'en_cours')->count());
        $this->assertSame(2, CycleElevage::query()->where('statut', 'termine')->count());
        $this->assertSame(5, DistributionAliment::query()->count());
        $this->assertSame(4, DepenseCycle::query()->count());
        $this->assertSame(7, PrelevementEau::query()->count());
        $this->assertSame(3, Recolte::query()->count());
        $this->assertSame(3, Vente::query()->where('statut', 'payee')->count());
        $this->assertSame(2, MouvementStock::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'agent@example.com', 'role' => User::ROLE_AGENT]);

        $cycleTestVente = CycleElevage::query()
            ->where('notes', '[DEMO] Cycle prêt pour test de vente')
            ->firstOrFail();
        $recolteTestVente = Recolte::query()
            ->where('observations', '[DEMO] Récolte disponible à vendre')
            ->firstOrFail();

        $this->assertSame(175, $cycleTestVente->effectif_actuel);
        $this->assertSame('18.50', $recolteTestVente->quantite_kg);
        $this->assertSame(0, $recolteTestVente->ventes()->count());
    }

    public function test_demo_harvest_can_be_sold_and_paid_income_rises_without_changing_live_stock(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $cycle = CycleElevage::query()
            ->where('notes', '[DEMO] Cycle prêt pour test de vente')
            ->firstOrFail();
        $harvest = Recolte::query()
            ->where('observations', '[DEMO] Récolte disponible à vendre')
            ->firstOrFail();

        $this->actingAs($user)
            ->postJson('/api/ventes', [
                'recolte_id' => $harvest->id,
                'date_vente' => now()->toDateString(),
                'client_nom' => 'Client de test',
                'quantite_kg' => 18.5,
                'prix_unitaire_kg' => 9500,
                'mode_paiement' => 'virement',
                'statut' => 'payee',
            ])
            ->assertCreated()
            ->assertJsonPath('montant_total', '175750.00');

        $this->assertSame(175, $cycle->fresh()->effectif_actuel);
        $revenues = $this->getJson('/api/cycles-elevage/'.$cycle->id.'/finance')
            ->assertOk()
            ->json('revenus_encaisses');
        $this->assertSame(175750.0, (float) $revenues);
    }

    public function test_restock_changes_inventory_and_feed_distribution_increases_cycle_expenses(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $cycle = CycleElevage::query()
            ->where('notes', '[DEMO] Cycle prêt pour test de vente')
            ->firstOrFail();
        $feed = Aliment::query()
            ->where('nom', 'Granulés démarrage (stock critique)')
            ->firstOrFail();

        $this->actingAs($user)
            ->patchJson('/api/aliments/'.$feed->id, ['stock_actuel' => 40])
            ->assertOk()
            ->assertJsonPath('stock_actuel', '40.00');

        $this->assertSame(0.0, (float) $this->getJson('/api/cycles-elevage/'.$cycle->id.'/finance')
            ->assertOk()
            ->json('depenses_alimentaires'));

        $this->postJson('/api/distributions-aliment', [
            'cycle_elevage_id' => $cycle->id,
            'aliment_id' => $feed->id,
            'date_distribution' => now()->toDateString(),
            'quantite_kg' => 2,
            'prix_unitaire_kg' => 3200,
        ])
            ->assertCreated()
            ->assertJsonPath('montant_total', '6400.00');

        $this->assertSame('38.00', $feed->fresh()->stock_actuel);
        $this->assertDatabaseHas('mouvements_stock', [
            'aliment_id' => $feed->id,
            'type' => 'ajustement',
            'stock_avant' => '12.00',
            'stock_apres' => '40.00',
        ]);
        $this->assertSame(6400.0, (float) $this->getJson('/api/cycles-elevage/'.$cycle->id.'/finance')
            ->assertOk()
            ->json('depenses_alimentaires'));
        $this->assertSame(175, $cycle->fresh()->effectif_actuel);
    }
}
