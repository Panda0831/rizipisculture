<?php

namespace Tests\Feature\Api;

use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CycleCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_seal_and_verify_cycle_traceability_via_python_crypto_service(): void
    {
        $user = User::factory()->create();
        $farm = Exploitation::factory()->for($user)->create();
        $basin = Bassin::factory()->for($farm)->create();
        $cycle = CycleElevage::factory()->for($basin)->create(['statut' => 'en_cours']);
        $harvest = Recolte::factory()->forCycle($cycle)->create(['quantite_kg' => 80]);
        Vente::factory()->forRecolte($harvest)->create(['statut' => 'payee', 'montant_total' => 720000]);

        $expectedSha = str_repeat('a', 64);
        $expectedSig = str_repeat('b', 64);

        Http::fake([
            'http://127.0.0.1:8090/sign' => Http::response([
                'algorithm' => 'HMAC-SHA256 (from scratch)',
                'sha256' => $expectedSha,
                'signature_hex' => $expectedSig,
                'key_id' => '0123456789abcdef',
            ], 200),
            'http://127.0.0.1:8090/verify' => Http::response([
                'valid' => true,
                'algorithm' => 'HMAC-SHA256 (from scratch)',
                'sha256' => $expectedSha,
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson("/api/cycles-elevage/{$cycle->id}/certificat")
            ->assertOk()
            ->assertJsonPath('sha256', $expectedSha)
            ->assertJsonPath('signature_hex', $expectedSig)
            ->assertJsonPath('algorithm', 'HMAC-SHA256 (from scratch)');

        $this->assertDatabaseHas('cycle_elevages', [
            'id' => $cycle->id,
            'certificat_sha256' => $expectedSha,
            'certificat_signature' => $expectedSig,
        ]);

        $this->postJson("/api/cycles-elevage/{$cycle->id}/certificat/verifier")
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('sha256_scelle', $expectedSha);

        $this->getJson("/api/cycles-elevage/{$cycle->id}/tracabilite")
            ->assertOk()
            ->assertJsonPath('certificat.sha256', $expectedSha);
    }

    public function test_certificate_routes_enforce_farm_isolation_and_agent_restrictions(): void
    {
        $owner = User::factory()->create();
        $farm = Exploitation::factory()->for($owner)->create();
        $basin = Bassin::factory()->for($farm)->create();
        $cycle = CycleElevage::factory()->for($basin)->create();

        $agent = User::factory()->create(['role' => User::ROLE_AGENT, 'exploitation_id' => $farm->id]);
        $otherUser = User::factory()->create();

        $this->actingAs($agent)
            ->postJson("/api/cycles-elevage/{$cycle->id}/certificat")
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->postJson("/api/cycles-elevage/{$cycle->id}/certificat")
            ->assertNotFound();

        $this->actingAs($owner)
            ->postJson("/api/cycles-elevage/{$cycle->id}/certificat/verifier")
            ->assertUnprocessable();
    }
}
