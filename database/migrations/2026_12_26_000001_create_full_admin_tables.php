<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_groups', function (Blueprint $t) {
            $t->id();
            $t->string('code', 48)->unique();
            $t->string('name', 100);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->string('notes', 255)->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('customer_group_id')->nullable()->constrained('customer_groups')->nullOnDelete();
        });

        Schema::create('customer_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $t->string('label', 60)->default('Primary');
            $t->text('recipient_name');
            $t->text('phone');
            $t->text('line1');
            $t->text('line2')->nullable();
            $t->string('city', 80);
            $t->string('state', 80);
            $t->string('pincode', 12);
            $t->string('country', 4)->default('IN');
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('manager_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->string('shipping_class', 24)->default('STANDARD');
            $t->string('hsn_code', 16)->nullable();
            $t->string('seo_title', 160)->nullable();
            $t->string('seo_description', 320)->nullable();
        });

        Schema::table('variants', function (Blueprint $t) {
            $t->string('spec_status', 24)->default('UNVERIFIED');
            $t->string('spec_flag_reason', 255)->nullable();
            $t->unsignedInteger('weight_grams')->nullable();
            $t->unsignedInteger('length_cm')->nullable();
            $t->unsignedInteger('width_cm')->nullable();
            $t->unsignedInteger('height_cm')->nullable();
        });

        Schema::table('build_inquiries', function (Blueprint $t) {
            $t->string('status', 24)->default('NEW');
            $t->foreignId('assigned_to')->nullable()->constrained('admin_users')->nullOnDelete();
        });

        Schema::table('build_records', function (Blueprint $t) {
            $t->foreignId('assigned_to')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->foreignId('verified_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->foreignId('assembly_approved_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamp('assembly_approved_at')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('admin_override')->default(false);
        });

        Schema::create('spec_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained('variants')->cascadeOnDelete();
            $t->string('status', 24);
            $t->foreignId('actor_id')->constrained('admin_users')->restrictOnDelete();
            $t->text('reason')->nullable();
            $t->unsignedInteger('spec_version')->default(1);
            $t->timestamps();
        });

        Schema::create('compatibility_rules', function (Blueprint $t) {
            $t->id();
            $t->string('code', 64)->unique();
            $t->string('name', 140);
            $t->string('severity', 16)->default('BLOCKER');
            $t->boolean('enabled')->default(true);
            $t->string('owner_role', 24)->default('admin');
            $t->string('source_category', 80);
            $t->string('target_category', 80);
            $t->string('rule_type', 32)->default('EXACT_MATCH');
            $t->string('source_attribute', 80);
            $t->string('target_attribute', 80);
            $t->integer('margin_value')->default(0);
            $t->string('message', 255);
            $t->unsignedInteger('published_version')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->constrained('admin_users')->restrictOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('rule_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rule_id')->constrained('compatibility_rules')->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->json('definition');
            $t->string('state', 20)->default('draft');
            $t->boolean('test_passed')->default(false);
            $t->timestamp('tested_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->foreignId('actor_id')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['rule_id', 'version']);
        });

        Schema::create('peripheral_rules', function (Blueprint $t) {
            $t->id();
            $t->string('code', 64)->unique();
            $t->string('name', 140);
            $t->string('source_category', 80);
            $t->string('target_category', 80);
            $t->string('rule_kind', 24)->default('RECOMMEND');
            $t->string('message', 255);
            $t->boolean('enabled')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('product_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $t->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $t->string('link_kind', 32)->default('ACCESSORY');
            $t->timestamps();
            $t->unique(['product_id', 'related_product_id', 'link_kind']);
        });

        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 48)->nullable()->unique();
            $t->string('name', 140);
            $t->string('kind', 24);
            $t->string('discount_type', 24);
            $t->unsignedBigInteger('discount_value');
            $t->unsignedBigInteger('min_order_paise')->nullable();
            $t->unsignedBigInteger('max_discount_paise')->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('per_customer_limit')->default(1);
            $t->unsignedInteger('times_used')->default(0);
            $t->boolean('stackable')->default(false);
            $t->boolean('exclude_from_coupons')->default(true);
            $t->string('status', 24)->default('DRAFT');
            $t->string('suspend_reason', 180)->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('promotion_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->json('snapshot');
            $t->foreignId('actor_id')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['promotion_id', 'version']);
        });

        Schema::create('bundle_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('variants')->restrictOnDelete();
            $t->unsignedInteger('quantity')->default(1);
            $t->timestamps();
            $t->unique(['promotion_id', 'variant_id']);
        });

        Schema::create('promotion_targets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $t->string('target_type', 24);
            $t->unsignedBigInteger('target_id');
            $t->timestamps();
            $t->unique(['promotion_id', 'target_type', 'target_id']);
        });

        Schema::create('shipping_zones', function (Blueprint $t) {
            $t->id();
            $t->string('code', 48)->unique();
            $t->string('name', 120);
            $t->json('pincode_prefixes');
            $t->json('states');
            $t->boolean('express_enabled')->default(false);
            $t->boolean('pickup_enabled')->default(false);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('shipping_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $t->string('shipping_class', 24);
            $t->unsignedBigInteger('base_charge_paise')->default(0);
            $t->unsignedBigInteger('per_kg_paise')->default(0);
            $t->unsignedInteger('volumetric_divisor')->default(5000);
            $t->unsignedBigInteger('free_shipping_min_paise')->nullable();
            $t->boolean('free_shipping_enabled')->default(false);
            $t->boolean('pickup_allowed')->default(true);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['zone_id', 'shipping_class']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 48)->unique();
            $t->string('checkout_group', 48)->nullable()->index();
            $t->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('manager_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->foreignId('build_record_id')->nullable()->constrained('build_records')->nullOnDelete();
            $t->string('fulfilment_mode', 16)->default('DELIVERY');
            $t->string('status', 32)->default('CONFIRMED')->index();
            $t->string('payment_status', 24)->default('PAID');
            $t->string('fulfilment_status', 24)->default('UNFULFILLED');
            $t->string('pre_hold_status', 32)->nullable();
            $t->string('pre_hold_fulfilment_status', 24)->nullable();
            $t->boolean('cancellation_hold')->default(false);
            $t->unsignedBigInteger('priority_sequence')->nullable();
            $t->unsignedBigInteger('subtotal_paise')->default(0);
            $t->unsignedBigInteger('discount_paise')->default(0);
            $t->unsignedBigInteger('shipping_paise')->default(0);
            $t->unsignedBigInteger('tax_paise')->default(0);
            $t->unsignedBigInteger('total_paise')->default(0);
            $t->unsignedBigInteger('paid_paise')->default(0);
            $t->unsignedBigInteger('balance_paise')->default(0);
            $t->foreignId('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            $t->string('coupon_code', 48)->nullable();
            $t->text('customer_name');
            $t->text('customer_email');
            $t->text('customer_phone')->nullable();
            $t->json('shipping_address')->nullable();
            $t->string('billing_gstin', 32)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('dispatched_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
        });

        Schema::create('promotion_uses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('promotion_id')->constrained('promotions')->restrictOnDelete();
            $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('discount_paise')->default(0);
            $t->string('status', 16)->default('APPLIED');
            $t->timestamp('restored_at')->nullable();
            $t->timestamps();
            $t->unique(['promotion_id', 'order_id']);
        });

        Schema::create('shipping_quotes', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 48)->unique();
            $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $t->foreignId('zone_id')->nullable()->constrained('shipping_zones')->nullOnDelete();
            $t->string('shipping_class', 24)->default('STANDARD');
            $t->unsignedInteger('computed_weight_grams')->default(0);
            $t->unsignedBigInteger('calculated_charge_paise')->nullable();
            $t->unsignedBigInteger('confirmed_charge_paise')->nullable();
            $t->string('status', 28)->default('PENDING_CONFIRMATION');
            $t->string('reason', 255)->nullable();
            $t->foreignId('confirmed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamp('confirmed_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('variants')->restrictOnDelete();
            $t->string('sku', 32);
            $t->string('product_name', 160);
            $t->string('option_label', 100);
            $t->string('hsn_code', 16)->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_price_paise');
            $t->unsignedBigInteger('discount_paise')->default(0);
            $t->decimal('gst_rate', 5, 2)->default(18);
            $t->unsignedBigInteger('tax_paise')->default(0);
            $t->unsignedBigInteger('line_total_paise');
            $t->boolean('is_bundle_item')->default(false);
            $t->timestamps();
        });

        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->string('event_type', 48);
            $t->string('from_status', 32)->nullable();
            $t->string('to_status', 32)->nullable();
            $t->text('note')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });

        Schema::create('order_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('admin_users')->restrictOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('order_serials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $t->foreignId('variant_id')->constrained('variants')->restrictOnDelete();
            $t->string('serial_number', 120);
            $t->foreignId('recorded_by')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('tally_references', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->string('voucher_number', 80);
            $t->date('voucher_date')->nullable();
            $t->string('notes', 255)->nullable();
            $t->foreignId('recorded_by')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('waiting_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('variants')->restrictOnDelete();
            $t->unsignedInteger('needed_qty')->default(1);
            $t->unsignedInteger('allocated_qty')->default(0);
            $t->unsignedInteger('priority_rank')->default(1);
            $t->string('customer_choice', 16)->default('PENDING');
            $t->string('status', 20)->default('WAITING');
            $t->timestamp('wait_until')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->string('kind', 24);
            $t->string('gateway_code', 48);
            $t->string('external_reference', 120);
            $t->unsignedBigInteger('amount_paise');
            $t->unsignedBigInteger('gateway_cost_paise')->default(0);
            $t->string('status', 20)->default('CAPTURED');
            $t->foreignId('recorded_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payment_exceptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->string('kind', 32);
            $t->unsignedBigInteger('expected_paise')->default(0);
            $t->unsignedBigInteger('received_paise')->default(0);
            $t->string('status', 16)->default('OPEN');
            $t->text('resolution_note')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->string('carrier', 64);
            $t->string('awb_number', 120)->nullable();
            $t->string('tracking_url', 255)->nullable();
            $t->string('status', 20)->default('PACKING');
            $t->foreignId('packed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->foreignId('dispatched_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamp('packed_at')->nullable();
            $t->timestamp('dispatched_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('order_cancellation_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('requested_by_customer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('requested_by_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->string('reason_code', 40);
            $t->text('reason_detail')->nullable();
            $t->string('status', 20)->default('PENDING');
            $t->string('stage_at_request', 36)->default('EARLY_GATEWAY_ONLY');
            $t->unsignedBigInteger('max_deduction_paise')->default(0);
            $t->unsignedBigInteger('requested_deduction_paise')->default(0);
            $t->foreignId('decided_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->text('decision_note')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('cancellations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $t->foreignId('request_id')->constrained('order_cancellation_requests')->restrictOnDelete();
            $t->unsignedBigInteger('gross_paid_paise');
            $t->unsignedBigInteger('deduction_paise')->default(0);
            $t->unsignedBigInteger('net_refund_paise');
            $t->boolean('promo_restored')->default(false);
            $t->foreignId('approved_by')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('cancellation_refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cancellation_id')->unique()->constrained('cancellations')->cascadeOnDelete();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->unsignedBigInteger('amount_paise');
            $t->string('status', 20)->default('PENDING');
            $t->string('offline_method', 32)->nullable();
            $t->string('external_reference', 120)->nullable();
            $t->foreignId('confirmed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamp('refunded_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('sales_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('build_inquiry_id')->constrained('build_inquiries')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->string('event_type', 48);
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 48)->unique();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->string('subject', 180);
            $t->string('category', 32)->default('TECH_SUPPORT');
            $t->string('priority', 16)->default('MEDIUM');
            $t->string('status', 24)->default('OPEN');
            $t->string('evidence_status', 24)->default('NOT_REQUIRED');
            $t->text('resolution_summary')->nullable();
            $t->string('reopen_reason', 255)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('ticket_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->string('action', 48);
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('import_runs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 24);
            $t->string('filename', 160);
            $t->string('status', 20)->default('PREVIEWED');
            $t->unsignedInteger('row_count')->default(0);
            $t->unsignedInteger('applied_count')->default(0);
            $t->unsignedInteger('conflict_count')->default(0);
            $t->json('summary');
            $t->foreignId('actor_id')->constrained('admin_users')->restrictOnDelete();
            $t->timestamp('committed_at')->nullable();
            $t->timestamp('rolled_back_at')->nullable();
            $t->foreignId('rolled_back_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('import_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('import_run_id')->constrained('import_runs')->cascadeOnDelete();
            $t->string('target_table', 48);
            $t->unsignedBigInteger('target_id');
            $t->json('before_data');
            $t->json('after_data');
            $t->unsignedInteger('before_version');
            $t->unsignedInteger('applied_version');
            $t->timestamps();
        });

        Schema::create('export_jobs', function (Blueprint $t) {
            $t->id();
            $t->uuid('reference')->unique();
            $t->string('scope', 20);
            $t->string('format', 12);
            $t->json('filters');
            $t->string('status', 20)->default('READY');
            $t->string('file_path', 255);
            $t->char('manifest_sha256', 64);
            $t->unsignedInteger('row_count')->default(0);
            $t->foreignId('requested_by')->constrained('admin_users')->restrictOnDelete();
            $t->timestamp('expires_at');
            $t->timestamps();
        });

        Schema::create('export_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('export_job_id')->nullable()->constrained('export_jobs')->nullOnDelete();
            $t->foreignId('actor_id')->constrained('admin_users')->restrictOnDelete();
            $t->string('scope', 20);
            $t->string('action', 24);
            $t->json('filters');
            $t->char('manifest_sha256', 64)->nullable();
            $t->string('reason', 255)->nullable();
            $t->timestamps();
        });

        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            foreach (['UPDATE', 'DELETE'] as $action) {
                $trigger = 'export_audit_logs_no_'.strtolower($action);
                $sql = $driver === 'sqlite'
                    ? "CREATE TRIGGER {$trigger} BEFORE {$action} ON export_audit_logs BEGIN SELECT RAISE(ABORT, 'append-only'); END"
                    : "CREATE TRIGGER {$trigger} BEFORE {$action} ON export_audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'append-only'";
                DB::unprepared($sql);
            }
        }

        Schema::create('content_pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('kind', 24)->default('PAGE');
            $t->string('title', 160);
            $t->text('summary')->nullable();
            $t->longText('body');
            $t->string('seo_title', 160)->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->boolean('published')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('updated_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('content_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('content_page_id')->constrained('content_pages')->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->json('snapshot');
            $t->foreignId('actor_id')->constrained('admin_users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['content_page_id', 'version']);
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 255)->unique();
            $t->string('to_path', 255);
            $t->unsignedSmallInteger('status_code')->default(301);
            $t->boolean('enabled')->default(true);
            $t->unsignedInteger('hits')->default(0);
            $t->foreignId('updated_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->string('code', 64)->unique();
            $t->string('channel', 16);
            $t->string('event_name', 80);
            $t->string('subject', 180)->nullable();
            $t->text('body');
            $t->boolean('enabled')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('updated_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->uuid('reference')->unique();
            $t->string('channel', 16);
            $t->string('template_code', 64);
            $t->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('recipient_masked', 120);
            $t->string('status', 20)->default('QUEUED');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('last_error', 255)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'notifications', 'message_templates', 'redirects', 'content_versions', 'content_pages',
            'export_audit_logs', 'export_jobs', 'import_changes', 'import_runs',
            'ticket_events', 'support_tickets', 'sales_events',
            'cancellation_refunds', 'cancellations', 'order_cancellation_requests',
            'shipments', 'payment_exceptions', 'payment_transactions', 'waiting_orders',
            'tally_references', 'order_serials', 'order_notes', 'order_events', 'order_items',
            'shipping_quotes', 'promotion_uses', 'orders',
            'shipping_rules', 'shipping_zones',
            'promotion_targets', 'bundle_items', 'promotion_versions', 'promotions',
            'product_links', 'peripheral_rules', 'rule_versions', 'compatibility_rules', 'spec_checks',
            'customer_addresses',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::dropIfExists('customer_groups');
    }
};
