<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class-diagram groups A (listing & lifecycle) and shared taxonomy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('max_safe_hours', 8, 2); // F-01: e.g. cooked <= 12 h
            $table->boolean('is_high_risk')->default(false); // F-16
            $table->timestamps();
        });

        Schema::create('allergen_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('fda_code', 20)->unique();
            $table->timestamps();
        });

        Schema::create('dietary_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });

        Schema::create('schedule_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 20)->default('servings');
            $table->boolean('is_cooked')->default(false);
            $table->string('photo_path')->nullable();
            $table->text('ingredients')->nullable();
            $table->text('preparation_conditions')->nullable();
            $table->boolean('disclaimer_accepted')->default(false);
            $table->boolean('delivery_welcome')->default(false);
            $table->string('address');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->json('allergen_tag_ids')->nullable();
            $table->json('dietary_tag_ids')->nullable();
            $table->timestamps();
        });

        Schema::create('donation_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_template_id')->constrained()->cascadeOnDelete();
            $table->json('recurrence_days'); // F-03: ISO weekday numbers 1 (Mon) .. 7 (Sun)
            $table->time('auto_post_time');
            $table->decimal('safe_duration_hours', 6, 2);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('schedule_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_schedule_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->dateTime('response_deadline')->index(); // F-03: +30 min then auto-publish
            $table->string('status', 20)->default('awaiting_response')->index();
            $table->decimal('adjusted_quantity', 10, 2)->nullable();
            $table->unsignedBigInteger('food_listing_id')->nullable()->index();
            $table->timestamps();
            $table->unique(['donation_schedule_id', 'scheduled_at']); // idempotent generation
        });

        Schema::create('food_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('schedule_occurrence_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('available_quantity', 10, 2); // maintained under row lock (NFR-15)
            $table->decimal('fulfilled_quantity', 10, 2)->default(0);
            $table->string('unit', 20)->default('servings');
            $table->boolean('is_cooked')->default(false);
            $table->dateTime('prepared_at');
            $table->dateTime('safe_until')->index();
            $table->date('printed_expiry')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('delivery_welcome')->default(false)->index(); // F-13
            $table->boolean('disclaimer_accepted')->default(false); // F-01/F-16
            $table->text('ingredients')->nullable();
            $table->text('preparation_conditions')->nullable();
            $table->unsignedInteger('pickup_window_minutes')->default(120); // F-07 default 2 h
            $table->boolean('partial_claims_allowed')->default(true);
            $table->boolean('caution')->default(false); // F-16 high-risk badge
            $table->boolean('under_review')->default(false)->index(); // F-17 hidden pending review
            $table->string('address');
            $table->decimal('lat', 10, 7)->index(); // exact - never exposed publicly for households (NFR-10)
            $table->decimal('lng', 10, 7)->index();
            $table->decimal('approximate_lat', 10, 7)->index(); // public pin (F-05)
            $table->decimal('approximate_lng', 10, 7)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('alerts_dispatched_at')->nullable()->index(); // F-06 batching
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'safe_until']);
        });

        Schema::create('allergen_tag_food_listing', function (Blueprint $table) {
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('allergen_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['food_listing_id', 'allergen_tag_id']);
        });

        Schema::create('dietary_tag_food_listing', function (Blueprint $table) {
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dietary_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['food_listing_id', 'dietary_tag_id']);
        });

        Schema::create('archive_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->string('previous_status', 20);
            $table->timestamp('archived_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_logs');
        Schema::dropIfExists('dietary_tag_food_listing');
        Schema::dropIfExists('allergen_tag_food_listing');
        Schema::dropIfExists('food_listings');
        Schema::dropIfExists('schedule_occurrences');
        Schema::dropIfExists('donation_schedules');
        Schema::dropIfExists('schedule_templates');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('dietary_tags');
        Schema::dropIfExists('allergen_tags');
        Schema::dropIfExists('food_categories');
    }
};
