<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevelationRequest extends Model
{
    protected $fillable = ['sale_id', 'requested_by', 'status', 'expires_at', 'completed_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(RevelationApproval::class, 'request_id');
    }
}
