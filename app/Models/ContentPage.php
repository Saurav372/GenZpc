<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentPage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published' => 'boolean', 'published_at' => 'datetime'];
}
