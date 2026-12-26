<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerGroup extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['discount_percent' => 'decimal:2'];

    public function customers(): HasMany
    {
        return $this->hasMany(User::class, 'customer_group_id');
    }
}
