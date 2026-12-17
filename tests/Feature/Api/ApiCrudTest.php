<?php

namespace Tests\Feature\Api;

use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\DistributionAliment;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Mortalite;
use App\Models\PrelevementEau;
use App\Models\Recolte;
use App\Models\Traitement;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ApiCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        /** @var Authenticatable $authUser */
        $authUser = $this->user;
        $this->actingAs($authUser);
    }

    public function test_all_business_resources_support_list_create_show_update_and_delete(): void
    {
        foreach ([
            'exploitations',
            'bassins',
            'especes',
            'cycles-elevage',
            'aliments',
            'distributions-aliment',
            'depenses-cycle',
            'mortalites',
            'prelevements-eau',
            'traitements',
            'recoltes',
            'ventes',
        ] as $resource) {
            [$payload, $updates, $updatedField, $updatedValue] = $this->payloadFor($resource);
            $baseUrl = "/api/{$resource}";

            $created = $this->postJson($baseUrl, $payload)->assertCreated();
            $id = $created->assertJsonStructure(['id'])->json('id');

            $this->getJson($baseUrl)
                ->assertOk()
                ->assertJsonPath('data.0.id', $id);
            $this->getJson("{$baseUrl}/{$id}")
                ->assertOk()
                ->assertJsonPath('id', $id);
            $updated = $this->patchJson("{$baseUrl}/{$id}", $updates)
                ->assertOk()
                ->assertJsonPath($updatedField, $updatedValue);

            if ($resource === 'distributions-aliment' || $resource === 'ventes') {
                $this->assertSame('28.00', $updated->json('montant_total'));
            }

            $this->deleteJson("{$baseUrl}/{$id}")->assertNoContent();
            $this->getJson("{$baseUrl}/{$id}")->assertNotFound();
        }
    }

    public function test_api_endpoints_require_authentication(): void
    {
        Auth::logout();

        $this->getJson('/api/exploitations')->assertUnauthorized();
    }

    public function test_users_cannot_read_or_list_another_users_exploitations(): void
    {
        $otherUserExploitation = Exploitation::factory()->create();

        $this->getJson('/api/exploitations')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson("/api/exploitations/{$otherUserExploitation->id}")->assertNotFound();
    }

    public function test_resource_search_matches_owned_records_without_exposing_other_users(): void
    {
        Exploitation::factory()->for($this->user)->create(['nom' => 'Lagoon Alpha']);
        Exploitation::factory()->for($this->user)->create(['nom' => 'Inland Beta']);
        Exploitation::factory()->create(['nom' => 'Lagoon Foreign']);

        $this->getJson('/api/exploitations?search=lagoon')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nom', 'Lagoon Alpha');

        $this->getJson('/api/exploitations?search[]=lagoon')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }

    public function test_users_cannot_update_or_delete_another_users_business_records(): void
    {
        $otherUser = User::factory()->create();
        $exploitation = Exploitation::factory()->for($otherUser)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $espece = Espece::factory()->create(['user_id' => $otherUser->id]);
        $cycle = CycleElevage::factory()->for($bassin)->for($espece)->create();
        $aliment = Aliment::factory()->for($exploitation)->create();
        $distribution = DistributionAliment::factory()->forCycle($cycle)->for($aliment)->create();
        $depense = DepenseCycle::factory()->forCycle($cycle)->create();
        $mortalite = Mortalite::factory()->forCycle($cycle)->create();
        $prelevement = PrelevementEau::factory()->forCycle($cycle)->create();
        $traitement = Traitement::factory()->forCycle($cycle)->create();
        $recolte = Recolte::factory()->forCycle($cycle)->create();
        $vente = Vente::factory()->forRecolte($recolte)->create();

        $records = [
            'exploitations' => $exploitation,
            'bassins' => $bassin,
            'especes' => $espece,
            'cycles-elevage' => $cycle,
            'aliments' => $aliment,
            'distributions-aliment' => $distribution,
            'depenses-cycle' => $depense,
            'mortalites' => $mortalite,
            'prelevements-eau' => $prelevement,
            'traitements' => $traitement,
            'recoltes' => $recolte,
            'ventes' => $vente,
        ];

        foreach ($records as $resource => $record) {
            $url = "/api/{$resource}/{$record->id}";

            $this->patchJson($url, [])->assertNotFound();
            $this->deleteJson($url)->assertNotFound();
        }

        $this->assertDatabaseHas('exploitations', ['id' => $exploitation->id]);
        $this->assertDatabaseHas('bassins', ['id' => $bassin->id]);
        $this->assertDatabaseHas('especes', ['id' => $espece->id]);
        $this->assertDatabaseHas('cycle_elevages', ['id' => $cycle->id]);
        $this->assertDatabaseHas('aliments', ['id' => $aliment->id]);
        $this->assertDatabaseHas('distribution_aliments', ['id' => $distribution->id]);
        $this->assertDatabaseHas('cycle_depenses', ['id' => $depense->id]);
        $this->assertDatabaseHas('mortalites', ['id' => $mortalite->id]);
        $this->assertDatabaseHas('prelevement_eaux', ['id' => $prelevement->id]);
        $this->assertDatabaseHas('traitements', ['id' => $traitement->id]);
        $this->assertDatabaseHas('recoltes', ['id' => $recolte->id]);
        $this->assertDatabaseHas('ventes', ['id' => $vente->id]);
    }

    public function test_shared_species_are_readable_but_only_their_owner_can_change_private_species(): void
    {
        $sharedSpecies = Espece::factory()->create(['user_id' => null]);
        $otherUserSpecies = Espece::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->getJson('/api/especes')
            ->assertOk()
            ->assertJsonFragment(['id' => $sharedSpecies->id]);
        $this->getJson("/api/especes/{$sharedSpecies->id}")->assertOk();
        $this->putJson("/api/especes/{$sharedSpecies->id}", ['nom_commun' => 'Modifiée'])->assertForbidden();
        $this->deleteJson("/api/especes/{$sharedSpecies->id}")->assertForbidden();
        $this->getJson("/api/especes/{$otherUserSpecies->id}")->assertNotFound();
        $this->putJson("/api/especes/{$otherUserSpecies->id}", ['nom_commun' => 'Modifiée'])->assertNotFound();

        $created = $this->postJson('/api/especes', ['nom_commun' => 'Mon espèce'])->assertCreated();
        $this->assertSame($this->user->id, $created->json('user_id'));
    }

    public function test_shared_and_foreign_feed_items_cannot_be_changed_or_used_for_stock_movements(): void
    {
        $sharedFeed = Aliment::factory()->create(['exploitation_id' => null]);
        $otherUser = User::factory()->create();
        $otherExploitation = Exploitation::factory()->for($otherUser)->create();
        $otherFeed = Aliment::factory()->for($otherExploitation)->create();

        $this->getJson("/api/aliments/{$sharedFeed->id}")->assertOk();
        $this->patchJson("/api/aliments/{$sharedFeed->id}", ['nom' => 'Modifié'])->assertForbidden();
        $this->deleteJson("/api/aliments/{$sharedFeed->id}")->assertForbidden();
        $this->getJson("/api/aliments/{$otherFeed->id}")->assertNotFound();
        $this->patchJson("/api/aliments/{$otherFeed->id}", ['nom' => 'Modifié'])->assertNotFound();

        $this->postJson('/api/aliments', ['nom' => 'Aliment global'])->assertUnprocessable()
            ->assertJsonValidationErrors('exploitation_id');

        $exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $cycle = CycleElevage::factory()->for($bassin)->for(Espece::factory()->create())->create();
        $this->postJson('/api/distributions-aliment', [
            'cycle_elevage_id' => $cycle->id,
            'aliment_id' => $sharedFeed->id,
            'date_distribution' => now()->toDateString(),
            'quantite_kg' => 1,
            'prix_unitaire_kg' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('aliment_id');

        $legacySharedDistribution = DistributionAliment::factory()
            ->for($cycle)
            ->for($sharedFeed, 'aliment')
            ->create();
        $this->patchJson("/api/distributions-aliment/{$legacySharedDistribution->id}", ['observations' => 'Modification'])
            ->assertForbidden();
        $this->deleteJson("/api/distributions-aliment/{$legacySharedDistribution->id}")->assertForbidden();
    }

    public function test_cycle_cannot_reference_another_users_private_species(): void
    {
        $exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $privateSpecies = Espece::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->postJson('/api/cycles-elevage', [
            'bassin_id' => $bassin->id,
            'espece_id' => $privateSpecies->id,
            'date_debut' => now()->toDateString(),
            'effectif_depart' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors('espece_id');
    }

    public function test_a_basin_cannot_have_two_active_cycles(): void
    {
        $exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $espece = Espece::factory()->create();
        CycleElevage::factory()->for($bassin)->for($espece)->create(['statut' => 'en_cours']);

        $this->postJson('/api/cycles-elevage', [
            'bassin_id' => $bassin->id,
            'espece_id' => $espece->id,
            'date_debut' => now()->toDateString(),
            'effectif_depart' => 100,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('bassin_id');
    }

    public function test_users_cannot_create_records_linked_to_another_users_data(): void
    {
        $foreignExploitation = Exploitation::factory()->create();
        $foreignBassin = Bassin::factory()->for($foreignExploitation)->create();
        $foreignCycle = CycleElevage::factory()->for($foreignBassin)->create();
        $foreignEspece = Espece::factory()->create(['user_id' => $foreignExploitation->user_id]);
        $foreignAliment = Aliment::factory()->for($foreignExploitation)->create();
        $foreignRecolte = Recolte::factory()->for($foreignCycle)->create();

        $this->postJson('/api/bassins', [
            'exploitation_id' => $foreignExploitation->id,
            'nom' => 'Bassin interdit',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('exploitation_id');

        $this->postJson('/api/cycles-elevage', [
            'bassin_id' => $foreignBassin->id,
            'espece_id' => $foreignEspece->id,
            'date_debut' => now()->toDateString(),
            'effectif_depart' => 100,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['bassin_id', 'espece_id']);

        $this->postJson('/api/aliments', [
            'exploitation_id' => $foreignExploitation->id,
            'nom' => 'Aliment interdit',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('exploitation_id');

        $this->postJson('/api/distributions-aliment', [
            'cycle_elevage_id' => $foreignCycle->id,
            'aliment_id' => $foreignAliment->id,
            'date_distribution' => now()->toDateString(),
            'quantite_kg' => 1,
            'prix_unitaire_kg' => 5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cycle_elevage_id', 'aliment_id']);

        $this->postJson('/api/mortalites', [
            'cycle_elevage_id' => $foreignCycle->id,
            'date_deces' => now()->toDateString(),
            'nombre' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cycle_elevage_id');

        $this->postJson('/api/prelevements-eau', [
            'bassin_id' => $foreignBassin->id,
            'cycle_elevage_id' => $foreignCycle->id,
            'date_prelevement' => now()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('bassin_id');

        $this->postJson('/api/traitements', [
            'bassin_id' => $foreignBassin->id,
            'cycle_elevage_id' => $foreignCycle->id,
            'date_traitement' => now()->toDateString(),
            'produit' => 'Produit interdit',
            'motif' => 'Test isolation',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('bassin_id');

        $this->postJson('/api/recoltes', [
            'cycle_elevage_id' => $foreignCycle->id,
            'date_recolte' => now()->toDateString(),
            'quantite_kg' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cycle_elevage_id');

        $this->postJson('/api/ventes', [
            'recolte_id' => $foreignRecolte->id,
            'date_vente' => now()->toDateString(),
            'client_nom' => 'Client interdit',
            'quantite_kg' => 1,
            'prix_unitaire_kg' => 5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('recolte_id');
    }

    public function test_updates_cannot_link_owned_records_to_another_users_references(): void
    {
        $foreignUser = User::factory()->create();
        $foreignExploitation = Exploitation::factory()->for($foreignUser)->create();
        $foreignBassin = Bassin::factory()->for($foreignExploitation)->create();
        $foreignEspece = Espece::factory()->create(['user_id' => $foreignUser->id]);
        $foreignCycle = CycleElevage::factory()->for($foreignBassin)->for($foreignEspece)->create();
        $foreignAliment = Aliment::factory()->for($foreignExploitation)->create();
        $foreignRecolte = Recolte::factory()->forCycle($foreignCycle)->create();

        $exploitation = Exploitation::factory()->for($this->user)->create();
        $bassin = Bassin::factory()->for($exploitation)->create();
        $espece = Espece::factory()->create(['user_id' => $this->user->id]);
        $cycle = CycleElevage::factory()->for($bassin)->for($espece)->create();
        $aliment = Aliment::factory()->for($exploitation)->create();
        $distribution = DistributionAliment::factory()->forCycle($cycle)->for($aliment)->create();
        $mortalite = Mortalite::factory()->forCycle($cycle)->create();
        $prelevement = PrelevementEau::factory()->forCycle($cycle)->create();
        $traitement = Traitement::factory()->forCycle($cycle)->create();
        $recolte = Recolte::factory()->forCycle($cycle)->create();
        $vente = Vente::factory()->forRecolte($recolte)->create();

        $this->patchJson("/api/bassins/{$bassin->id}", ['exploitation_id' => $foreignExploitation->id])
            ->assertUnprocessable()->assertJsonValidationErrors('exploitation_id');
        $this->patchJson("/api/cycles-elevage/{$cycle->id}", [
            'bassin_id' => $foreignBassin->id,
            'espece_id' => $foreignEspece->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['bassin_id', 'espece_id']);
        $this->patchJson("/api/aliments/{$aliment->id}", ['exploitation_id' => $foreignExploitation->id])
            ->assertUnprocessable()->assertJsonValidationErrors('exploitation_id');
        $this->patchJson("/api/distributions-aliment/{$distribution->id}", [
            'cycle_elevage_id' => $foreignCycle->id,
            'aliment_id' => $foreignAliment->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['cycle_elevage_id', 'aliment_id']);
        $this->patchJson("/api/mortalites/{$mortalite->id}", ['cycle_elevage_id' => $foreignCycle->id])
            ->assertUnprocessable()->assertJsonValidationErrors('cycle_elevage_id');
        $this->patchJson("/api/prelevements-eau/{$prelevement->id}", ['cycle_elevage_id' => $foreignCycle->id])
            ->assertUnprocessable()->assertJsonValidationErrors('cycle_elevage_id');
        $this->patchJson("/api/traitements/{$traitement->id}", ['cycle_elevage_id' => $foreignCycle->id])
            ->assertUnprocessable()->assertJsonValidationErrors('cycle_elevage_id');
        $this->patchJson("/api/recoltes/{$recolte->id}", ['cycle_elevage_id' => $foreignCycle->id])
            ->assertUnprocessable()->assertJsonValidationErrors('cycle_elevage_id');
        $this->patchJson("/api/ventes/{$vente->id}", ['recolte_id' => $foreignRecolte->id])
            ->assertUnprocessable()->assertJsonValidationErrors('recolte_id');

        $this->assertDatabaseHas('bassins', ['id' => $bassin->id, 'exploitation_id' => $exploitation->id]);
        $this->assertDatabaseHas('cycle_elevages', ['id' => $cycle->id, 'bassin_id' => $bassin->id, 'espece_id' => $espece->id]);
        $this->assertDatabaseHas('aliments', ['id' => $aliment->id, 'exploitation_id' => $exploitation->id]);
        $this->assertDatabaseHas('distribution_aliments', ['id' => $distribution->id, 'cycle_elevage_id' => $cycle->id, 'aliment_id' => $aliment->id]);
        $this->assertDatabaseHas('mortalites', ['id' => $mortalite->id, 'cycle_elevage_id' => $cycle->id]);
        $this->assertDatabaseHas('prelevement_eaux', ['id' => $prelevement->id, 'bassin_id' => $bassin->id, 'cycle_elevage_id' => $cycle->id]);
        $this->assertDatabaseHas('traitements', ['id' => $traitement->id, 'bassin_id' => $bassin->id, 'cycle_elevage_id' => $cycle->id]);
        $this->assertDatabaseHas('recoltes', ['id' => $recolte->id, 'cycle_elevage_id' => $cycle->id]);
        $this->assertDatabaseHas('ventes', ['id' => $vente->id, 'recolte_id' => $recolte->id]);
    }

    /** @return array{array<string, mixed>, array<string, mixed>, string, mixed} */
    private function payloadFor(string $resource): array
    {
        $exploitation = fn (): Exploitation => Exploitation::factory()->for($this->user)->create();
        $bassin = function () use ($exploitation): Bassin {
            return Bassin::factory()->for($exploitation())->create();
        };
        $cycle = function () use ($bassin): CycleElevage {
            return CycleElevage::factory()
                ->for($bassin())
                ->for(Espece::factory()->create())
                ->create();
        };

        return match ($resource) {
            'exploitations' => [
                ['nom' => 'Ferme API'], ['nom' => 'Ferme API modifiée'], 'nom', 'Ferme API modifiée',
            ],
            'bassins' => [
                ['exploitation_id' => $exploitation()->id, 'nom' => 'Bassin API'],
                ['nom' => 'Bassin API modifié'], 'nom', 'Bassin API modifié',
            ],
            'especes' => [
                ['nom_commun' => 'Tilapia API'], ['nom_commun' => 'Tilapia modifié'], 'nom_commun', 'Tilapia modifié',
            ],
            'cycles-elevage' => (function () use ($bassin): array {
                $pond = $bassin();

                return [[
                    'bassin_id' => $pond->id,
                    'espece_id' => Espece::factory()->create()->id,
                    'date_debut' => now()->toDateString(),
                    'effectif_depart' => 250,
                ], ['notes' => 'Mise à jour API'], 'notes', 'Mise à jour API'];
            })(),
            'aliments' => [
                ['exploitation_id' => $exploitation()->id, 'nom' => 'Granulés API'],
                ['nom' => 'Granulés API modifiés'], 'nom', 'Granulés API modifiés',
            ],
            'distributions-aliment' => (function () use ($cycle, $exploitation): array {
                $feedingCycle = $cycle();
                $feed = Aliment::factory()->for($exploitation())->create();

                return [[
                    'cycle_elevage_id' => $feedingCycle->id,
                    'aliment_id' => $feed->id,
                    'date_distribution' => now()->toDateString(),
                    'quantite_kg' => 2.5,
                    'prix_unitaire_kg' => 8,
                ], ['quantite_kg' => 3.5], 'quantite_kg', '3.50'];
            })(),
            'depenses-cycle' => (function () use ($cycle): array {
                $cycleRecord = $cycle();

                return [[
                    'cycle_elevage_id' => $cycleRecord->id,
                    'date_depense' => now()->toDateString(),
                    'categorie' => 'energie',
                    'description' => 'Électricité API',
                    'montant' => 15,
                ], ['montant' => 18], 'montant', '18.00'];
            })(),
            'mortalites' => (function () use ($cycle): array {
                return [[
                    'cycle_elevage_id' => $cycle()->id,
                    'date_deces' => now()->toDateString(),
                    'nombre' => 2,
                ], ['cause' => 'Test API'], 'cause', 'Test API'];
            })(),
            'prelevements-eau' => (function () use ($bassin): array {
                $pond = $bassin();
                $activeCycle = CycleElevage::factory()
                    ->for($pond)
                    ->for(Espece::factory()->create())
                    ->create();

                return [[
                    'bassin_id' => $pond->id,
                    'cycle_elevage_id' => $activeCycle->id,
                    'date_prelevement' => now()->toDateString(),
                    'ph' => 7,
                ], ['ph' => 7.5], 'ph', '7.5'];
            })(),
            'traitements' => (function () use ($bassin): array {
                $pond = $bassin();

                return [[
                    'bassin_id' => $pond->id,
                    'date_traitement' => now()->toDateString(),
                    'produit' => 'Produit API',
                    'motif' => 'Prévention',
                ], ['motif' => 'Motif modifié'], 'motif', 'Motif modifié'];
            })(),
            'recoltes' => (function () use ($cycle): array {
                return [[
                    'cycle_elevage_id' => $cycle()->id,
                    'date_recolte' => now()->toDateString(),
                    'quantite_kg' => 12,
                ], ['quantite_kg' => 13], 'quantite_kg', '13.00'];
            })(),
            'ventes' => (function () use ($cycle): array {
                $harvest = Recolte::factory()->for($cycle())->create();

                return [[
                    'recolte_id' => $harvest->id,
                    'date_vente' => now()->toDateString(),
                    'client_nom' => 'Client API',
                    'quantite_kg' => 2.5,
                    'prix_unitaire_kg' => 8,
                ], ['quantite_kg' => 3.5], 'quantite_kg', '3.50'];
            })(),
            default => throw new \InvalidArgumentException("Ressource API non prise en charge : {$resource}"),
        };
    }
}
