<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A business or NGO. Owned by one user; donors and recipients may
        // operate as an organization or as individuals (organization_id null).
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->index();
            $table->string('registration_number', 64)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique('owner_id');
        });

        Schema::create('donor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('donor_type', 20); // OrganizationType subset
            $table->timestamps();
        });

        Schema::create('recipient_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient_type', 20); // individual | ngo | shelter
            // Max servings this recipient can take per day (capacity mgmt).
            $table->unsignedInteger('daily_capacity')->default(20);
            $table->unsignedInteger('people_served')->default(1);
            // 1 (lowest) .. 5 (highest). Set by admin on verification.
            $table->unsignedTinyInteger('priority_level')->default(2);
            $table->boolean('can_self_pickup')->default(true);
            $table->json('preferred_category_ids')->nullable();
            $table->timestamps();
        });

        Schema::create('rider_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vehicle_type', 20)->default('bicycle');
            $table->boolean('is_available')->default(false)->index();
            $table->decimal('current_latitude', 10, 7)->nullable();
            $table->decimal('current_longitude', 10, 7)->nullable();
            $table->timestamp('location_updated_at')->nullable();
            $table->unsignedSmallInteger('service_radius_km')->default(10);
            $table->unsignedInteger('points')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_profiles');
        Schema::dropIfExists('recipient_profiles');
        Schema::dropIfExists('donor_profiles');
        Schema::dropIfExists('organizations');
    }
};
