<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Provider extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['public_config' => 'array', 'enabled' => 'boolean'];
}
