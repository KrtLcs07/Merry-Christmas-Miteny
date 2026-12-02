<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityPassword extends Model
{
    protected $fillable = ['slot_number', 'label', 'password_hash', 'configured_at'];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['configured_at' => 'datetime'];
    }
}
