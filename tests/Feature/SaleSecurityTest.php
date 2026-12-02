<?php

namespace Tests\Feature;

use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\User;
use App\Services\SaleService;
use App\Services\SodiumEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SaleSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'qr-security.token_hmac_key' => base64_encode(random_bytes(32)),
            'qr-security.token_encryption_key' => base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)),
            'qr-security.etu_encryption_key' => base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)),
        ]);
    }

    public function test_sale_encrypts_etu_and_repeat_submission_is_idempotent(): void
    {
        $seller = User::factory()->create();
        $code = $this->availableCode();
        $key = (string) Str::uuid();

        $first = app(SaleService::class)->sell($code, $seller, 'ETU-12345', $key);
        $retry = app(SaleService::class)->sell($code, $seller, 'ETU-12345', $key);

        $this->assertSame($first->id, $retry->id);
        $this->assertNotSame('ETU-12345', $first->etu_encrypted);
        $this->assertSame('ETU-12345', app(SodiumEncryptionService::class)->decryptEtu($first->etu_encrypted));
        $this->assertSame('sold', $code->fresh()->status);
    }

    public function test_a_sold_code_cannot_be_sold_again_with_a_new_submission(): void
    {
        $seller = User::factory()->create();
        $code = $this->availableCode();
        $service = app(SaleService::class);
        $service->sell($code, $seller, 'ETU-12345', (string) Str::uuid());

        $this->expectException(RuntimeException::class);
        $service->sell($code, $seller, 'ETU-67890', (string) Str::uuid());
    }

    public function test_sellers_cannot_open_admin_routes(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_disabled_accounts_cannot_log_in(): void
    {
        $seller = User::factory()->create(['is_active' => false]);

        $this->post(route('login.store'), [
            'username' => $seller->username,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_invalid_sale_does_not_flash_the_etu_to_the_session(): void
    {
        $seller = User::factory()->create();
        $code = $this->availableCode();

        $this->actingAs($seller)
            ->from(route('seller.confirm', $code))
            ->post(route('seller.sell', $code), [
                'etu' => 'PRIVATE-ETU',
                'submission_key' => 'not-a-uuid',
                'confirm' => '1',
            ])
            ->assertSessionHasErrors('submission_key')
            ->assertSessionMissing('_old_input.etu');
    }

    private function availableCode(): Code
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $batch = CodeBatch::create([
            'reference' => 'GEN-TEST-'.Str::random(8),
            'generated_by' => $admin->id,
            'quantity' => 1,
        ]);

        return Code::create([
            'batch_id' => $batch->id,
            'reference' => 'QR-TEST-'.Str::random(8),
            'token_hash' => hash('sha256', Str::random(32)),
            'token_encrypted' => 'not-used-by-this-test',
            'status' => 'available',
            'generated_by' => $admin->id,
            'generated_at' => now(),
        ]);
    }
}
