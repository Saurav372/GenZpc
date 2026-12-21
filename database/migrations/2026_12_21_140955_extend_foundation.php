<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->uuid('public_id')->nullable()->unique();
            $t->unsignedInteger('session_epoch')->default(0);
            $t->string('status', 24)->default('active');
            $t->timestamp('last_login_at')->nullable();
        });
        Schema::table('role_permissions', fn (Blueprint $t) => $t->string('scope', 32)->default('all'));
        Schema::create('customer_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users');
            $t->string('kind', 20);
            $t->string('normalized', 255);
            $t->timestamp('verified_at');
            $t->unique(['customer_id', 'kind']);
            $t->unique(['kind', 'normalized']);
            $t->timestamps();
        });
        Schema::create('login_identities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users');
            $t->string('provider', 32);
            $t->string('subject', 255);
            $t->unique(['provider', 'subject']);
            $t->unique(['customer_id', 'provider']);
            $t->timestamps();
        });
        foreach (['admin' => 'admin_users', 'customer' => 'users'] as $type => $owner) {
            Schema::create($type.'_sessions', function (Blueprint $t) use ($owner, $type) {
                $t->id();
                $t->foreignId($type.'_id')->constrained($owner);
                $t->char('token_digest', 64)->unique();
                $t->unsignedInteger('epoch');
                $t->dateTime('expires_at')->index();
                $t->dateTime('last_activity_at');
                $t->dateTime('revoked_at')->nullable();
                $t->dateTime('mfa_at')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('verification_challenges', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('purpose', 32);
            $t->char('context_digest', 64)->index();
            $t->char('proof_digest', 64);
            $t->unsignedInteger('attempts')->default(0);
            $t->dateTime('expires_at')->index();
            $t->dateTime('used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('recovery_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('users');
            $t->char('code_digest', 64)->unique();
            $t->dateTime('consumed_at')->nullable();
            $t->dateTime('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('recovery_requests', function (Blueprint $t) {
            $t->id();
            $t->uuid('reference')->unique();
            $t->foreignId('customer_id')->constrained('users');
            $t->foreignId('opened_by')->constrained('admin_users');
            $t->foreignId('reviewed_by')->nullable()->constrained('admin_users');
            $t->string('state', 24);
            $t->string('proof_kind', 32)->nullable();
            $t->char('claim_digest', 64)->nullable();
            $t->unsignedInteger('epoch');
            $t->dateTime('expires_at');
            $t->timestamps();
        });
        Schema::create('providers', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 32);
            $t->string('code', 64);
            $t->string('environment', 32);
            $t->json('public_config');
            $t->string('secret_ref');
            $t->boolean('enabled');
            $t->unsignedInteger('version');
            $t->unique(['kind', 'code', 'environment']);
            $t->timestamps();
        });
        Schema::create('webhook_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('provider_id')->constrained();
            $t->char('external_key', 64);
            $t->string('kind', 64);
            $t->dateTime('verified_at');
            $t->dateTime('received_at');
            $t->longText('payload');
            $t->string('state', 32);
            $t->dateTime('processed_at')->nullable();
            $t->string('error_code', 64)->nullable();
            $t->unique(['provider_id', 'external_key']);
            $t->index(['state', 'received_at']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['webhook_events', 'providers', 'recovery_requests', 'recovery_codes', 'verification_challenges', 'customer_sessions', 'admin_sessions', 'login_identities', 'customer_contacts'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('role_permissions', fn (Blueprint $t) => $t->dropColumn('scope'));
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['public_id']);
            $t->dropColumn(['public_id', 'session_epoch', 'status', 'last_login_at']);
        });
    }
};
