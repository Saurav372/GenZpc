<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['pincode_prefixes' => 'array', 'states' => 'array', 'express_enabled' => 'boolean', 'pickup_enabled' => 'boolean', 'active' => 'boolean'];

    public function rules(): HasMany
    {
        return $this->hasMany(ShippingRule::class, 'zone_id');
    }
}
