<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class-diagram groups B and I (discovery & dietary).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('keywords')->nullable();
            $table->json('filters')->nullable();
            $table->decimal('radius_km', 6, 2)->nullable();
            $table->decimal('min_quantity', 10, 2)->nullable();
            $table->unsignedInteger('min_remaining_minutes')->nullable();
            $table->boolean('override_allergens')->default(false);
            $table->unsignedInteger('page')->default(1);
            $table->unsignedInteger('result_count')->default(0);
            $table->unsignedInteger('duration_ms')->default(0); // NFR-2 evidence
            $table->timestamp('searched_at');
            $table->timestamps();
        });

        Schema::create('watch_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->decimal('radius_km', 5, 2); // F-06: 0.5 - 10 km
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('dietary_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('dietary_profile_dietary_tag', function (Blueprint $table) {
            $table->foreignId('dietary_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dietary_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['dietary_profile_id', 'dietary_tag_id']);
        });

        Schema::create('allergen_tag_dietary_profile', function (Blueprint $table) {
            $table->foreignId('dietary_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('allergen_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['dietary_profile_id', 'allergen_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allergen_tag_dietary_profile');
        Schema::dropIfExists('dietary_profile_dietary_tag');
        Schema::dropIfExists('dietary_profiles');
        Schema::dropIfExists('watch_zones');
        Schema::dropIfExists('search_logs');
    }
};
