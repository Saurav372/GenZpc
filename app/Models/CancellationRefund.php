<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CancellationRefund extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['refunded_at' => 'datetime'];

    public function cancellation(): BelongsTo
    {
        return $this->belongsTo(Cancellation::class, 'cancellation_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
