<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettingVersion extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['value' => 'array', 'effective_at' => 'datetime'];
}
