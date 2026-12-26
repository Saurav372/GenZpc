<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscription extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = ['email' => 'encrypted', 'requested_at' => 'datetime'];
}
