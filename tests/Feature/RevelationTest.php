<?php

namespace Tests\Feature;

use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\RevelationRequest;
use App\Models\Sale;
use App\Models\SecurityPassword;
use App\Models\User;
use App\Services\SodiumEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RevelationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'qr-security.etu_encryption_key' => base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)),
            'qr-security.revelation_minutes' => 10,
        ]);
    }

    public function test_etu_is_returned_only_after_all_three_secrets_are_validated(): void
    {
        [$admin, $revelation, $secrets] = $this->configuredRevelation();
        $this->actingAs($admin);

        foreach (array_slice($secrets, 0, 2) as $secret) {
            $response = $this->post(route('admin.revelation.validate', $revelation), ['password' => $secret]);
            $response->assertRedirect(route('admin.revelation', $revelation));
            $response->assertDontSee('ETU-PRIVATE-123');
        }

        $response = $this->post(route('admin.revelation.validate', $revelation), ['password' => $secrets[2]]);

        $response->assertOk();
        $response->assertSee('ETU-PRIVATE-123');
        $this->assertSame('approved', $revelation->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'etu_revealed']);
        $this->assertStringNotContainsString('ETU-PRIVATE-123', DB::table('audit_logs')->get()->toJson());
    }

    public function test_an_incorrect_secret_rejects_the_request_and_prevents_reuse(): void
    {
        [$admin, $revelation] = $this->configuredRevelation();

        $this->actingAs($admin)
            ->post(route('admin.revelation.validate', $revelation), ['password' => 'incorrect-secret'])
            ->assertRedirect(route('admin.code', $revelation->sale->code_id))
            ->assertSessionHasErrors('revelation');

        $this->assertSame('rejected', $revelation->fresh()->status);
    }

    public function test_expired_revelation_cannot_be_used(): void
    {
        [$admin, $revelation, $secrets] = $this->configuredRevelation();
        $revelation->update(['expires_at' => now()->subSecond()]);

        $this->actingAs($admin)
            ->post(route('admin.revelation.validate', $revelation), ['password' => $secrets[0]])
            ->assertRedirect(route('admin.code', $revelation->sale->code_id))
            ->assertSessionHasErrors('revelation');

        $this->assertSame('expired', $revelation->fresh()->status);
    }

    private function configuredRevelation(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'vendeur']);
        $batch = CodeBatch::create([
            'reference' => 'GEN-REVEAL-'.Str::random(8),
            'generated_by' => $admin->id,
            'quantity' => 1,
        ]);
        $code = Code::create([
            'batch_id' => $batch->id,
            'reference' => 'QR-REVEAL-'.Str::random(8),
            'token_hash' => hash('sha256', Str::random(32)),
            'token_encrypted' => 'not-used-by-this-test',
            'status' => 'sold',
            'generated_by' => $admin->id,
            'generated_at' => now(),
        ]);
        $sale = Sale::create([
            'code_id' => $code->id,
            'etu_encrypted' => app(SodiumEncryptionService::class)->encryptEtu('ETU-PRIVATE-123'),
            'seller_id' => $seller->id,
            'sold_at' => now(),
            'submission_key' => (string) Str::uuid(),
        ]);
        $revelation = RevelationRequest::create([
            'sale_id' => $sale->id,
            'requested_by' => $admin->id,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);
        $secrets = [];
        foreach (range(1, 3) as $slot) {
            $secret = 'DistinctTestSecret-'.$slot;
            $secrets[] = $secret;
            SecurityPassword::create([
                'slot_number' => $slot,
                'label' => 'Responsable '.$slot,
                'password_hash' => Hash::make($secret),
                'configured_at' => now(),
            ]);
        }

        return [$admin, $revelation, $secrets];
    }
}
