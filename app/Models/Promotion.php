<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['stackable' => 'boolean', 'exclude_from_coupons' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function bundleItems(): HasMany
    {
        return $this->hasMany(BundleItem::class, 'promotion_id');
    }

    public function uses(): HasMany
    {
        return $this->hasMany(PromotionUse::class, 'promotion_id');
    }
}
