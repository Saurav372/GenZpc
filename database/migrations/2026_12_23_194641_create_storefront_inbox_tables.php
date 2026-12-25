<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('build_inquiries', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->text('contact');
            $table->string('primary_use', 32);
            $table->text('budget');
            $table->text('notes')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
        Schema::create('newsletter_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->char('email_key', 64)->unique();
            $table->text('email');
            $table->timestamp('requested_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscriptions');
        Schema::dropIfExists('build_inquiries');
    }
};
