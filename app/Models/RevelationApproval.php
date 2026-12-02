<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RevelationApproval extends Model
{
    public $timestamps = false;

    protected $fillable = ['request_id', 'slot_number', 'status', 'validated_at'];
}
