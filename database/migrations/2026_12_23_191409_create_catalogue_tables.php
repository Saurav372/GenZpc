<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories');
            $t->string('name', 90);
            $t->string('slug', 120)->unique();
            $t->json('attributes');
            $t->unsignedInteger('position')->default(0);
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });
        foreach (['brands', 'manufacturers'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name', 100)->unique();
                $t->timestamps();
            });
        }
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name', 160);
            $t->string('slug')->unique();
            $t->foreignId('brand_id')->constrained();
            $t->foreignId('primary_category_id')->constrained('categories');
            $t->text('short_description');
            $t->string('status', 16)->default('draft');
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->index(['primary_category_id', 'status']);
        });
        Schema::create('variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('manufacturer_id')->constrained();
            $t->string('genzpc_sku', 32)->unique();
            $t->string('option_label', 100);
            $t->string('model')->nullable();
            $t->string('manufacturer_sku')->nullable();
            $t->string('revision', 40)->nullable();
            $t->unsignedBigInteger('regular')->nullable();
            $t->unsignedBigInteger('sale')->nullable();
            $t->unsignedBigInteger('mrp')->nullable();
            $t->boolean('mrp_applicable')->default(true);
            $t->decimal('gst', 5, 2)->nullable();
            $t->string('image')->nullable();
            $t->string('status', 16)->default('draft');
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->index(['product_id', 'status']);
        });
        Schema::create('spec_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->unsignedInteger('version');
            $t->foreignId('editor_id')->nullable()->constrained('admin_users');
            $t->json('specs');
            $t->timestamps();
            $t->unique(['variant_id', 'version']);
        });
        Schema::create('catalogue_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('display_threshold')->default(10);
            $t->unsignedInteger('low_threshold')->nullable();
        });
        DB::table('catalogue_settings')->insert(['id' => 1]);
        Schema::create('stock_balances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->unique()->constrained();
            $t->unsignedInteger('physical')->default(0);
            $t->unsignedInteger('low_override')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('stock_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->string('reference')->unique();
            $t->unsignedInteger('quantity');
            $t->string('state', 16);
            $t->timestamps();
            $t->index(['variant_id', 'state']);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->uuid('event_key')->unique();
            $t->unsignedInteger('before_qty');
            $t->integer('delta');
            $t->unsignedInteger('after_qty');
            $t->string('reason');
            $t->foreignId('actor_id')->constrained('admin_users');
            $t->timestamps();
        });
        Schema::create('low_stock_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->unique()->constrained();
            $t->unsignedInteger('threshold');
            $t->timestamp('opened_at');
            $t->timestamp('cleared_at')->nullable();
        });
        Schema::create('restock_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->text('recipient');
            $t->char('digest', 64);
            $t->timestamp('consent_at');
            $t->timestamp('unsubscribed_at')->nullable();
            $t->unique(['variant_id', 'digest']);
        });
        Schema::create('restock_sends', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained('restock_subscriptions');
            $t->foreignId('movement_id')->constrained('stock_movements');
            $t->string('state', 20)->default('pending');
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->unique(['subscription_id', 'movement_id']);
        });
        Schema::create('review_eligibilities', function (Blueprint $t) {
            $t->id();
            $t->string('order_reference', 96);
            $t->foreignId('customer_id')->constrained('users');
            $t->foreignId('product_id')->constrained();
            $t->timestamp('completed_at');
            $t->unique(['order_reference', 'product_id']);
        });
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('eligibility_id')->unique()->constrained('review_eligibilities');
            $t->unsignedTinyInteger('rating');
            $t->text('body');
            $t->string('moderation', 16)->default('pending');
            $t->foreignId('moderator_id')->nullable()->constrained('admin_users');
            $t->timestamp('moderated_at')->nullable();
            $t->timestamps();
        });
        Schema::create('media_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->string('original');
            $t->string('state', 20);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['media_tasks', 'reviews', 'review_eligibilities', 'restock_sends', 'restock_subscriptions', 'low_stock_alerts', 'stock_movements', 'stock_reservations', 'stock_balances', 'catalogue_settings', 'spec_versions', 'variants', 'products', 'manufacturers', 'brands', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
