<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['verified_at' => 'datetime', 'received_at' => 'datetime'];
}
