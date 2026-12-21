<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foundation_ticks', function (Blueprint $t) {
            $t->id();
            $t->string('state', 20);
            $t->dateTime('started_at')->index();
            $t->dateTime('finished_at')->nullable();
            $t->dateTime('cleanup_at')->nullable()->index();
            $t->unsignedInteger('duration_ms')->nullable();
            $t->unsignedInteger('processed')->default(0);
            $t->unsignedInteger('recovered')->default(0);
            $t->index(['state', 'started_at']);
        });
        Schema::create('foundation_deliveries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('kind', 16);
            $t->string('channel', 16);
            $t->text('recipient')->nullable();
            $t->string('state', 24);
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->dateTime('available_at');
            $t->timestamps();
            $t->index(['state', 'available_at']);
            $t->index(['state', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foundation_deliveries');
        Schema::dropIfExists('foundation_ticks');
    }
};
