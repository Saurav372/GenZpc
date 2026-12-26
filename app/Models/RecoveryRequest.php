<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecoveryRequest extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['expires_at' => 'datetime'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'opened_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }
}
