<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleVersion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['definition' => 'array', 'test_passed' => 'boolean', 'tested_at' => 'datetime', 'published_at' => 'datetime'];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(CompatibilityRule::class, 'rule_id');
    }
}
