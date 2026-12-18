<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('display_name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 30)->nullable();
            $table->boolean('phone_verified')->default(false);
            // Roles live on one table (SRS §2.3): donor | recipient | volunteer | ngo | admin
            $table->string('role', 20)->index();
            $table->string('donor_type', 20)->nullable()->index(); // restaurant | household
            $table->string('status', 20)->default('active')->index(); // active | suspended | banned
            $table->string('suspension_reason')->nullable();
            $table->timestamp('suspended_until')->nullable();
            $table->boolean('legal_disclaimer_accepted')->default(false); // F-16
            $table->integer('total_points')->default(0); // derived from the point ledger (F-10)
            $table->decimal('reputation_score', 3, 2)->nullable(); // derived (F-15)
            $table->timestamp('claim_restricted_until')->nullable(); // F-07 no-show restriction
            $table->string('last_ip', 45)->nullable();
            $table->string('device_fingerprint', 64)->nullable();
            $table->boolean('anonymous_leaderboard')->default(false); // F-12
            $table->string('anonymous_alias', 40)->nullable();
            // Donor-specific
            $table->boolean('business_verified')->default(false);
            $table->string('food_license')->nullable();
            $table->boolean('ngo_opt_in')->default(false); // F-14 eligibility
            // Volunteer-specific
            $table->boolean('onboarding_accepted')->default(false);
            // NGO-specific
            $table->string('organization_name')->nullable();
            $table->string('registration_number')->nullable();
            $table->boolean('organization_verified')->default(false);
            // Admin-specific
            $table->boolean('super_admin')->default(false);
            $table->timestamp('last_action_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
