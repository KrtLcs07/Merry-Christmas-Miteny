<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Code extends Model
{
    protected $fillable = [
        'batch_id', 'reference', 'token_hash', 'token_encrypted', 'status',
        'generated_by', 'generated_at', 'revoked_at', 'revocation_reason',
    ];

    protected function casts(): array
    {
        return ['generated_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(CodeBatch::class, 'batch_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }
}
