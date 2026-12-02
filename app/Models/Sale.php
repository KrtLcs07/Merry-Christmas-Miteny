<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = ['code_id', 'etu_encrypted', 'seller_id', 'sold_at', 'submission_key'];

    protected function casts(): array
    {
        return ['sold_at' => 'datetime'];
    }

    public function code(): BelongsTo
    {
        return $this->belongsTo(Code::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
