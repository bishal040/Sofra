<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class-diagram groups G (communication), H (analytics) and J (administration).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event_type')->unique();
            $table->string('event_category', 30); // claims | listings | alerts | gamification | safety | account | messages
            $table->string('urgency', 10)->default('normal'); // high | normal | low
            $table->string('title_template');
            $table->text('body_template');
            $table->boolean('email_default')->default(true);
            $table->boolean('sms_default')->default(false);
            $table->timestamps();
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_category', 30);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->time('quiet_start')->nullable();
            $table->time('quiet_end')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'event_category']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // event key
            $table->string('event_category', 30);
            $table->string('urgency', 10);
            $table->string('title');
            $table->text('body');
            $table->string('url')->nullable();
            $table->json('channels'); // external channels selected at send time
            $table->string('delivery_state', 20)->index();
            $table->boolean('read')->default(false);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read']);
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 10); // in_app | email | sms
            $table->string('delivery_status', 20); // delivered | queued | sent | failed | skipped
            $table->string('detail')->nullable();
            $table->timestamp('logged_at');
            $table->timestamps();
        });

        Schema::create('chat_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('read_only')->default(false);
            $table->timestamp('closed_at')->nullable()->index();
            $table->unsignedInteger('retention_days')->default(90); // F-19
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_thread_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 1000);
            $table->boolean('redacted')->default(false);
            $table->timestamp('sent_at');
            $table->timestamps();
        });

        Schema::create('impact_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('donation_count')->default(0);
            $table->decimal('total_quantity', 12, 2)->default(0);
            $table->decimal('food_saved_kg', 12, 2)->default(0);
            $table->decimal('co2_saved_kg', 12, 2)->default(0);
            $table->decimal('meals', 12, 2)->default(0);
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->decimal('average_ratio', 8, 2)->default(0);
            $table->decimal('percentile', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('dashboard_caches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->json('payload');
            $table->timestamp('refreshed_at');
            $table->unsignedInteger('ttl_minutes')->default(60); // F-20 cached 1 h
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });

        Schema::create('analytics_caches', function (Blueprint $table) {
            $table->id();
            $table->date('start_date');
            $table->date('end_date');
            $table->json('payload');
            $table->timestamp('refreshed_at');
            $table->timestamps();
            $table->unique(['start_date', 'end_date']);
        });

        Schema::create('admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_type', 40)->index();
            $table->string('reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('performed_at');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete(); // null = system
            $table->string('action_type', 40)->index();
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('logged_at')->index();
            $table->timestamps();
            $table->index(['target_type', 'target_id']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->string('type', 10)->default('string'); // string | int | float | bool | json
            $table->string('group', 30)->default('general');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('user_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 40);
            $table->text('description')->nullable();
            $table->string('severity', 20)->default('medium');
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['user_reports', 'system_settings', 'audit_logs', 'admin_actions', 'analytics_caches',
            'dashboard_caches', 'impact_metrics', 'messages', 'chat_threads', 'notification_logs',
            'notifications', 'notification_preferences', 'notification_templates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
