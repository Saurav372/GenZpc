<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionUse extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['restored_at' => 'datetime'];
}
