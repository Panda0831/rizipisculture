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
        $expectedCiphertext = base64_encode('encrypted traceability');
        $expectedNonce = base64_encode(str_repeat('n', 12));
        $expectedTag = base64_encode(str_repeat('t', 16));

        Http::fake([
            'http://127.0.0.1:8090/encrypt' => Http::response([
                'algorithm' => 'AES-256-GCM',
                'sha256' => $expectedSha,
                'ciphertext' => $expectedCiphertext,
                'nonce' => $expectedNonce,
                'tag' => $expectedTag,
                'key_id' => '0123456789abcdef',
            ], 200),
            'http://127.0.0.1:8090/verify' => Http::response([
                'valid' => true,
                'algorithm' => 'AES-256-GCM',
                'sha256_actuel' => $expectedSha,
                'sha256_scelle' => $expectedSha,
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson("/api/cycles-elevage/{$cycle->id}/certificat")
            ->assertOk()
            ->assertJsonPath('sha256', $expectedSha)
            ->assertJsonPath('algorithm', 'AES-256-GCM')
            ->assertJsonPath('legacy', false);

        $this->assertDatabaseHas('cycle_elevages', [
            'id' => $cycle->id,
            'certificat_sha256' => $expectedSha,
            'certificat_signature' => null,
            'certificat_ciphertext' => $expectedCiphertext,
            'certificat_nonce' => $expectedNonce,
            'certificat_tag' => $expectedTag,
        ]);

        $this->postJson("/api/cycles-elevage/{$cycle->id}/certificat/verifier")
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('sha256_scelle', $expectedSha);

        $this->getJson("/api/cycles-elevage/{$cycle->id}/tracabilite")
            ->assertOk()
            ->assertJsonPath('certificat.sha256', $expectedSha)
            ->assertJsonPath('certificat.legacy', false);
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

    public function test_verification_rejects_a_mismatched_stored_certificate_hash(): void
    {
        $user = User::factory()->create();
        $farm = Exploitation::factory()->for($user)->create();
        $basin = Bassin::factory()->for($farm)->create();
        $cycle = CycleElevage::factory()->for($basin)->create();
        $cycle->forceFill([
            'certificat_sha256' => str_repeat('a', 64),
            'certificat_ciphertext' => base64_encode('sealed payload'),
            'certificat_nonce' => base64_encode(str_repeat('n', 12)),
            'certificat_tag' => base64_encode(str_repeat('t', 16)),
        ])->save();

        Http::fake([
            'http://127.0.0.1:8090/verify' => Http::response([
                'valid' => true,
                'algorithm' => 'AES-256-GCM',
                'sha256_actuel' => str_repeat('b', 64),
                'sha256_scelle' => str_repeat('b', 64),
            ]),
        ]);

        $this->actingAs($user)
            ->postJson("/api/cycles-elevage/{$cycle->id}/certificat/verifier")
            ->assertOk()
            ->assertJsonPath('valid', false);
    }

    public function test_legacy_hmac_certificates_must_be_resealed_before_verification(): void
    {
        $user = User::factory()->create();
        $farm = Exploitation::factory()->for($user)->create();
        $basin = Bassin::factory()->for($farm)->create();
        $cycle = CycleElevage::factory()->for($basin)->create();
        $cycle->forceFill([
            'certificat_sha256' => str_repeat('a', 64),
            'certificat_signature' => str_repeat('b', 64),
            'certificat_algorithm' => 'HMAC-SHA256 (from scratch)',
        ])->save();

        $this->actingAs($user)
            ->getJson("/api/cycles-elevage/{$cycle->id}/tracabilite")
            ->assertOk()
            ->assertJsonPath('certificat.legacy', true);

        $this->postJson("/api/cycles-elevage/{$cycle->id}/certificat/verifier")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Ce certificat HMAC est ancien. Rescellez la traçabilité au format AES-256-GCM avant de la vérifier.');
    }
}
