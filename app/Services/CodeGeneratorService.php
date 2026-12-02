<?php

namespace App\Services;

use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\GenerationPreview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CodeGeneratorService
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly SodiumEncryptionService $encryption,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function preview(User $user, int $quantity): GenerationPreview
    {
        $entries = [];
        for ($i = 0; $i < $quantity; $i++) {
            $token = $this->tokens->newToken();
            $entries[] = [
                'reference' => 'QR-'.Str::upper(Str::random(12)),
                'hash' => $this->tokens->fingerprint($token),
                'encrypted' => $this->encryption->encryptToken($token),
            ];
        }

        return GenerationPreview::create([
            'id' => (string) Str::uuid(),
            'created_by' => $user->id,
            'payload_encrypted' => json_encode($entries, JSON_THROW_ON_ERROR),
            'expires_at' => now()->addMinutes(config('qr-security.preview_minutes')),
        ]);
    }

    public function confirm(GenerationPreview $preview, User $user): CodeBatch
    {
        return DB::transaction(function () use ($preview, $user) {
            $locked = GenerationPreview::query()->lockForUpdate()->findOrFail($preview->id);

            if ($locked->created_by !== $user->id || $locked->confirmed_at || $locked->expires_at->isPast()) {
                throw new RuntimeException('Cet aperçu a expiré ou a déjà été utilisé.');
            }

            $entries = json_decode($locked->payload_encrypted, true, flags: JSON_THROW_ON_ERROR);
            $batch = CodeBatch::create([
                'reference' => 'GEN-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'generated_by' => $user->id,
                'quantity' => count($entries),
            ]);

            foreach ($entries as $entry) {
                Code::create([
                    'batch_id' => $batch->id,
                    'reference' => $entry['reference'],
                    'token_hash' => $entry['hash'],
                    'token_encrypted' => $entry['encrypted'],
                    'status' => 'available',
                    'generated_by' => $user->id,
                    'generated_at' => now(),
                ]);
            }

            $locked->update(['confirmed_at' => now(), 'payload_encrypted' => '[]']);

            return $batch;
        });
    }

    public function previewImages(GenerationPreview $preview): array
    {
        $entries = json_decode($preview->payload_encrypted, true, flags: JSON_THROW_ON_ERROR);

        return array_map(
            fn (array $entry) => [
                'reference' => $entry['reference'],
                'image' => base64_encode($this->qrCodes->png($this->encryption->decryptToken($entry['encrypted']))),
            ],
            $entries,
        );
    }
}
