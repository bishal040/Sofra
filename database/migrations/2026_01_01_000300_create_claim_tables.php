<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class-diagram groups C (claims & disputes) and E (volunteer & NGO).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity_claimed', 10, 2);
            $table->timestamp('claimed_at')->useCurrent();
            $table->timestamp('estimated_arrival')->nullable();
            $table->timestamp('pickup_deadline')->useCurrent()->index(); // F-07 default +2 h
            $table->string('status', 20)->default('confirmed')->index();
            $table->string('status_before_dispute', 20)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('recipient_confirmed_at')->nullable(); // F-08 "I collected it"
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('concluded_at')->nullable(); // left the active state
            $table->boolean('delivery_requested')->default(false);
            $table->string('claim_ip', 45)->nullable();
            $table->string('device_fingerprint', 64)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->morphs('verifiable'); // Claim | DeliveryAssignment | CollectionStop
            $table->string('code', 6)->index();
            $table->string('type', 20);
            $table->boolean('used')->default(false);
            $table->unsignedTinyInteger('attempts')->default(0); // F-08 max 5
            $table->boolean('locked')->default(false);
            $table->timestamp('first_confirmed_at')->nullable();
            $table->timestamp('second_confirmed_at')->nullable();
            $table->foreignId('first_confirmer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('second_confirmer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('no_show_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claim_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('respondent_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason_category', 40);
            $table->text('description');
            $table->string('status', 20)->default('open')->index();
            $table->timestamp('opened_at');
            $table->string('resolution', 30)->nullable();
            $table->string('consequence', 30)->nullable();
            $table->foreignId('loser_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('dispute_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->timestamp('uploaded_at');
            $table->timestamps();
        });

        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('volunteer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('pickup_deadline')->nullable()->index(); // F-13: accept + 1 h
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->decimal('estimated_pickup_km', 6, 2)->nullable();
            $table->decimal('estimated_delivery_km', 6, 2)->nullable();
            $table->decimal('dropoff_lat', 10, 7)->nullable();
            $table->decimal('dropoff_lng', 10, 7)->nullable();
            $table->string('dropoff_address')->nullable();
            $table->timestamps();
        });

        Schema::create('collection_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ngo_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('collection_day'); // ISO weekday 1..7
            $table->time('collection_time');
            $table->decimal('capacity', 10, 2);
            $table->boolean('open_request')->default(false);
            $table->string('status', 20)->default('active')->index();
            $table->decimal('start_lat', 10, 7);
            $table->decimal('start_lng', 10, 7);
            $table->timestamps();
        });

        Schema::create('collection_schedule_donor', function (Blueprint $table) {
            $table->foreignId('collection_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['collection_schedule_id', 'donor_id']);
        });

        Schema::create('collection_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_schedule_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->dateTime('confirmation_deadline');
            $table->timestamp('confirmations_requested_at')->nullable(); // F-14 24 h request
            $table->string('status', 30)->default('scheduled')->index();
            $table->timestamps();
            $table->unique(['collection_schedule_id', 'scheduled_at'], 'coll_occ_schedule_scheduled_unique');
        });

        Schema::create('collection_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_occurrence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('route_order')->default(0); // nearest-neighbour order
            $table->string('status', 30)->default('awaiting_confirmation')->index();
            $table->decimal('confirmed_quantity', 10, 2)->nullable();
            $table->decimal('collected_quantity', 10, 2)->nullable();
            $table->timestamp('check_in_at')->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('address');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_stops');
        Schema::dropIfExists('collection_occurrences');
        Schema::dropIfExists('collection_schedule_donor');
        Schema::dropIfExists('collection_schedules');
        Schema::dropIfExists('delivery_assignments');
        Schema::dropIfExists('dispute_evidence');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('no_show_records');
        Schema::dropIfExists('verification_codes');
        Schema::dropIfExists('claims');
    }
};
