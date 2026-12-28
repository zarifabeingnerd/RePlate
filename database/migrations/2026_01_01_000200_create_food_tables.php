<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 60)->unique();
            $table->string('icon', 40)->nullable(); // bootstrap-icons name
            // Impact factors used when a donation completes.
            $table->decimal('kg_per_serving', 6, 3)->default(0.4);
            $table->decimal('co2_per_kg', 6, 3)->default(2.5);
            // Recommended max hours from preparation (food-safety guidance).
            $table->unsignedSmallInteger('max_shelf_hours')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Template that periodically generates food listings.
        Schema::create('recurring_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('food_category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('unit', 20);
            $table->string('storage_condition', 20);
            $table->string('frequency', 10);           // daily | weekly
            $table->json('days_of_week')->nullable();  // 0=Sun..6=Sat for weekly
            $table->time('publish_time');              // local time to post
            $table->unsignedSmallInteger('shelf_life_hours'); // expiry = publish + n
            $table->boolean('needs_delivery')->default(false);
            $table->string('pickup_address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_active')->default(true);
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('food_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('food_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('recurring_donation_id')->nullable()->constrained()->nullOnDelete();
            // Listings created together in one bulk submission share a batch.
            $table->uuid('batch_id')->nullable()->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity');            // original amount
            $table->unsignedInteger('quantity_remaining');  // not yet allocated
            $table->string('unit', 20);
            $table->decimal('estimated_weight_kg', 8, 2);
            $table->unsignedInteger('estimated_meals');
            $table->string('storage_condition', 20);
            $table->json('dietary_tags')->nullable();       // halal, vegetarian…
            $table->text('allergens')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('expires_at')->index();
            // Claim window: claims collected until this time, then allocated.
            $table->timestamp('claim_window_ends_at')->nullable();
            $table->timestamp('allocated_at')->nullable();
            $table->boolean('needs_delivery')->default(false);
            $table->string('pickup_address');
            $table->text('pickup_instructions')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('status', 24)->default('available');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'expires_at']);
            $table->index(['latitude', 'longitude']);
            $table->index(['donor_id', 'status']);
        });

        Schema::create('food_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_images');
        Schema::dropIfExists('food_listings');
        Schema::dropIfExists('recurring_donations');
        Schema::dropIfExists('food_categories');
    }
};
