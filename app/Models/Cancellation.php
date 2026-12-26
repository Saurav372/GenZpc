<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cancellation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['promo_restored' => 'boolean'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(OrderCancellationRequest::class, 'request_id');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(CancellationRefund::class, 'cancellation_id');
    }
}
