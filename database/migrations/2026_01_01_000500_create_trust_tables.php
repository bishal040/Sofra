<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class-diagram group F (trust & safety).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rater_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('rated_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('score'); // 1..5
            $table->string('feedback', 500)->nullable();
            $table->timestamp('rated_at')->index();
            $table->timestamps();
            $table->unique(['claim_id', 'rater_id', 'rated_id']); // F-15 once per party per claim
        });

        Schema::create('reputation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('score', 3, 2);
            $table->unsignedInteger('rating_count')->default(0);
            $table->boolean('flagged')->default(false);
            $table->timestamps();
        });

        Schema::create('food_safety_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('donor_type', 20)->nullable(); // null = applies to all donor types
            $table->boolean('high_risk')->default(false);
            $table->decimal('max_safe_hours', 8, 2)->nullable();
            $table->string('required_disclosure', 40)->nullable(); // ingredients | preparation_conditions
            $table->string('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('incident_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claim_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason_category', 40);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('strikes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason');
            $table->nullableMorphs('source'); // Dispute | ModerationFlag | IncidentReport
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('moderation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_type', 20); // duplicate | velocity | keyword | quantity
            $table->decimal('threshold', 10, 2)->nullable();
            $table->unsignedInteger('window_minutes')->nullable();
            $table->string('keyword')->nullable();
            $table->string('severity', 20)->default('medium');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('moderation_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('moderation_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rule_triggered', 20);
            $table->string('details')->nullable();
            $table->string('severity', 20)->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('decision', 30)->nullable(); // approve | remove_warn | remove_strike
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_flags');
        Schema::dropIfExists('moderation_rules');
        Schema::dropIfExists('strikes');
        Schema::dropIfExists('incident_reports');
        Schema::dropIfExists('food_safety_rules');
        Schema::dropIfExists('reputation_scores');
        Schema::dropIfExists('ratings');
    }
};
