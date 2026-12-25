<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('build_records', function (Blueprint $t) {
            $t->id();
            $t->string('owner', 72);
            $t->uuid('reference');
            $t->uuid('share')->nullable()->unique();
            $t->string('kind', 16);
            $t->json('parts');
            $t->bigInteger('total')->default(0);
            $t->string('status')->default('saved');
            $t->unsignedBigInteger('previous_id')->nullable();
            $t->timestamp('valid_until')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
            $t->unique(['owner', 'reference']);
        });
        Schema::create('shopping_lists', function (Blueprint $t) {
            $t->string('owner', 72)->primary();
            $t->json('contents');
            $t->unsignedInteger('version')->default(0);
            $t->timestamp('expires_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_lists');
        Schema::dropIfExists('build_records');
    }
};
