<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'cancellation_hold' => 'boolean',
        'shipping_address' => 'array',
        'customer_name' => 'encrypted',
        'customer_email' => 'encrypted',
        'customer_phone' => 'encrypted',
        'confirmed_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'manager_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class, 'order_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class, 'order_id');
    }

    public function serials(): HasMany
    {
        return $this->hasMany(OrderSerial::class, 'order_id');
    }

    public function tallyReferences(): HasMany
    {
        return $this->hasMany(TallyReference::class, 'order_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'order_id');
    }

    public function waitingOrder(): HasOne
    {
        return $this->hasOne(WaitingOrder::class, 'order_id');
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(OrderCancellationRequest::class, 'order_id');
    }
}
