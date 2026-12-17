<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_and_new_users_default_to_manager_role(): void
    {
        $manager = User::factory()->create();

        $this->assertSame(User::ROLE_MANAGER, $manager->role);
        $this->actingAs($manager)->postJson('/api/exploitations', ['nom' => 'Ferme test'])->assertCreated();
    }

    public function test_admin_can_manage_accounts_and_assign_a_role_and_exploitation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $farm = Exploitation::factory()->create();

        $created = $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'Agent de bassin',
            'email' => 'agent@example.test',
            'password' => 'password-123',
            'role' => User::ROLE_AGENT,
            'exploitation_id' => $farm->id,
        ])->assertCreated()->assertJsonPath('role', User::ROLE_AGENT);

        $this->getJson('/api/users')->assertOk()->assertJsonPath('data.0.email', 'agent@example.test');
        $this->assertDatabaseHas('users', [
            'id' => $created->json('id'),
            'exploitation_id' => $farm->id,
            'role' => User::ROLE_AGENT,
        ]);

        $this->patchJson('/api/users/'.$created->json('id'), ['role' => User::ROLE_MANAGER])
            ->assertOk()->assertJsonPath('role', User::ROLE_MANAGER);
    }

    public function test_first_admin_can_be_bootstrapped_from_an_existing_account(): void
    {
        $user = User::factory()->create();

        $this->artisan('users:promote-admin', ['email' => $user->email])->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => User::ROLE_ADMIN]);
    }

    public function test_non_admin_cannot_list_or_create_users(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();
    }

    public function test_agent_can_read_assigned_farm_and_record_mortality_but_cannot_edit_it(): void
    {
        $farm = Exploitation::factory()->create();
        $agent = User::factory()->create([
            'role' => User::ROLE_AGENT,
            'exploitation_id' => $farm->id,
        ]);
        $basin = Bassin::factory()->for($farm)->create();
        $cycle = CycleElevage::factory()->for($basin)->create();

        $this->actingAs($agent)->getJson('/api/exploitations')
            ->assertOk()->assertJsonPath('data.0.id', $farm->id);

        $created = $this->postJson('/api/mortalites', [
            'cycle_elevage_id' => $cycle->id,
            'date_deces' => now()->toDateString(),
            'nombre' => 2,
        ])->assertCreated();

        $this->patchJson('/api/mortalites/'.$created->json('id'), ['nombre' => 1])->assertForbidden();
        $this->deleteJson('/api/mortalites/'.$created->json('id'))->assertForbidden();
        $this->postJson('/api/exploitations', ['nom' => 'Interdit'])->assertForbidden();
    }

    public function test_agent_cannot_read_financial_data_or_create_financial_records(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)->getJson('/api/depenses-cycle')->assertForbidden();
        $this->getJson('/api/ventes')->assertForbidden();
        $this->postJson('/api/ventes', [])->assertForbidden();
    }

    public function test_me_endpoint_returns_authenticated_user_role_and_exploitation(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();

        $farm = Exploitation::factory()->create(['nom' => 'Ferme Sud']);
        $agent = User::factory()->create([
            'role' => User::ROLE_AGENT,
            'exploitation_id' => $farm->id,
        ]);

        $this->actingAs($agent)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('id', $agent->id)
            ->assertJsonPath('role', User::ROLE_AGENT)
            ->assertJsonPath('exploitation_id', $farm->id)
            ->assertJsonPath('exploitation.nom', 'Ferme Sud');
    }
}
