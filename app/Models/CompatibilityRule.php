<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompatibilityRule extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['enabled' => 'boolean'];

    public function versions(): HasMany
    {
        return $this->hasMany(RuleVersion::class, 'rule_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by');
    }
}
