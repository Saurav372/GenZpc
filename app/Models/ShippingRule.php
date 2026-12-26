<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRule extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['free_shipping_enabled' => 'boolean', 'pickup_allowed' => 'boolean', 'active' => 'boolean'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }
}
