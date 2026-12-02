<?php

namespace App\Services;

use App\Models\Code;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SaleService
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly SodiumEncryptionService $encryption,
    ) {}

    public function findByToken(string $token): ?Code
    {
        return Code::query()->where('token_hash', $this->tokens->fingerprint($token))->first();
    }

    public function sell(Code $code, User $seller, string $etu, string $submissionKey): Sale
    {
        return DB::transaction(function () use ($code, $seller, $etu, $submissionKey) {
            $existing = Sale::query()->where('submission_key', $submissionKey)->first();
            if ($existing) {
                if ($existing->seller_id !== $seller->id || $existing->code_id !== $code->id) {
                    throw new RuntimeException('La confirmation de vente n’est pas valide.');
                }

                return $existing;
            }

            $locked = Code::query()->lockForUpdate()->findOrFail($code->id);
            if ($locked->status !== 'available') {
                throw new RuntimeException('Ce code n’est plus disponible à la vente.');
            }

            $sale = Sale::create([
                'code_id' => $locked->id,
                'etu_encrypted' => $this->encryption->encryptEtu($etu),
                'seller_id' => $seller->id,
                'sold_at' => now(),
                'submission_key' => $submissionKey,
            ]);
            $locked->update(['status' => 'sold']);

            return $sale;
        });
    }
}
