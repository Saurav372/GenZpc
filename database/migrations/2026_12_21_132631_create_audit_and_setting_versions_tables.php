<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('admin_users')->restrictOnDelete();
            $table->string('subject_kind', 64);
            $table->string('subject_key');
            $table->string('action', 128);
            $table->json('change_set');
            $table->text('reason')->nullable();
            $table->uuid('correlation')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->index(['subject_kind', 'subject_key', 'created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index('correlation');

            $table->timestamps();
        });

        Schema::create('setting_versions', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 64);
            $table->string('name', 128);
            $table->unsignedInteger('version');
            $table->json('value');
            $table->foreignId('changed_by')->constrained('admin_users')->restrictOnDelete();
            $table->timestamp('effective_at');
            $table->timestamps();
            $table->unique(['scope', 'name', 'version']);
            $table->index(['scope', 'name', 'effective_at']);
        });

        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) { throw new \RuntimeException('Unsupported database for append-only triggers'); }
        foreach (['audit_events', 'setting_versions'] as $table) {
            foreach (['UPDATE', 'DELETE'] as $action) {
                $trigger = $table.'_no_'.strtolower($action);
                $sql = $driver === 'sqlite' ? "CREATE TRIGGER $trigger BEFORE $action ON $table BEGIN SELECT RAISE(ABORT, 'append-only'); END" : "CREATE TRIGGER $trigger BEFORE $action ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'append-only'";
                DB::unprepared($sql);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('setting_versions');
        Schema::dropIfExists('audit_events');
    }

};
