<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['summary' => 'array', 'committed_at' => 'datetime', 'rolled_back_at' => 'datetime'];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'actor_id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ImportChange::class, 'import_run_id');
    }
}
