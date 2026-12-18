<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class-diagram group D (gamification).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('min_points')->unique();
            $table->unsignedInteger('max_points')->nullable(); // null = no upper bound (Diamond)
            $table->string('badge_icon', 20)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('level_id')->nullable()->after('total_points')->constrained()->nullOnDelete();
        });

        Schema::create('point_rules', function (Blueprint $table) {
            $table->id();
            $table->string('action_key')->unique();
            $table->string('name');
            $table->integer('points');
            $table->unsignedInteger('daily_limit')->nullable(); // max points per user per day for this rule
            $table->string('validation_description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('point_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('claim_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points');
            $table->string('status', 20)->index(); // awarded | withheld | released | rejected | deducted
            $table->string('reason')->nullable();
            $table->string('event_key')->nullable()->unique(); // idempotency for earning events
            $table->foreignId('original_transaction_id')->nullable()->constrained('point_transactions')->nullOnDelete();
            $table->foreignId('decision_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('daily_point_caps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('point_rule_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->integer('earned_points')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'point_rule_id', 'date']);
        });

        Schema::create('abuse_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('point_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason');
            $table->string('severity', 20)->default('medium');
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description');
            $table->string('icon', 20)->nullable();
            $table->string('criteria_type', 30); // donation_count | meals_shared | streak_days | deliveries
            $table->unsignedInteger('criteria_value');
            $table->string('category', 20)->default('donor'); // donor | volunteer
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('badge_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at');
            $table->timestamps();
            $table->unique(['user_id', 'badge_id']); // F-11 idempotent
        });

        Schema::create('leaderboard_caches', function (Blueprint $table) {
            $table->id();
            $table->string('period', 10); // week | month | all
            $table->string('category', 20); // all | restaurant | household | volunteer
            $table->json('entries');
            $table->timestamp('refreshed_at');
            $table->timestamps();
            $table->unique(['period', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_caches');
        Schema::dropIfExists('badge_awards');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('abuse_flags');
        Schema::dropIfExists('daily_point_caps');
        Schema::dropIfExists('point_transactions');
        Schema::dropIfExists('point_rules');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('level_id');
        });
        Schema::dropIfExists('levels');
    }
};
