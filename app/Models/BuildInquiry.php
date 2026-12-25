<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildInquiry extends Model
{
    protected $fillable = ['name', 'contact', 'budget', 'notes', 'primary_use'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'contact' => 'encrypted', 'budget' => 'encrypted', 'notes' => 'encrypted', 'handled_at' => 'datetime'];
    }
}
