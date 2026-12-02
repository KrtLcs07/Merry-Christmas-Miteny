<?php

namespace Tests\Feature;

use App\Models\Code;
use App\Models\User;
use App\Services\CodeGeneratorService;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'qr-security.token_hmac_key' => base64_encode(random_bytes(32)),
            'qr-security.token_encryption_key' => base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)),
        ]);
    }

    public function test_codes_are_only_persisted_after_a_preview_is_confirmed_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->mock(QrCodeService::class)
            ->shouldReceive('png')
            ->twice()
            ->andReturn('png-test-data');
        $generator = app(CodeGeneratorService::class);

        $preview = $generator->preview($admin, 2);

        $this->assertSame(0, Code::count());
        $entries = json_decode($preview->payload_encrypted, true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $entries);
        $this->assertNotSame($entries[0]['hash'], $entries[1]['hash']);
        $this->assertCount(2, $generator->previewImages($preview));

        $batch = $generator->confirm($preview, $admin);
        $this->assertSame(2, $batch->quantity);
        $this->assertSame(2, Code::count());

        $this->expectException(RuntimeException::class);
        $generator->confirm($preview, $admin);
    }
}
