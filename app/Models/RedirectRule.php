<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RedirectRule extends Model
{
    protected $table = 'redirects';

    protected $guarded = ['id'];

    protected $casts = ['enabled' => 'boolean'];
}
