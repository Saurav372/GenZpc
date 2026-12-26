<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportChange extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['before_data' => 'array', 'after_data' => 'array'];
}
