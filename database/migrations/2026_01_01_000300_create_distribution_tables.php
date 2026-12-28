<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A recipient's request for part of a listing.
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('quantity_requested');
            $table->string('fulfillment_method', 20);
            $table->string('status', 24)->default('pending');
            $table->decimal('priority_score', 8, 3)->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            // One claim per recipient per listing prevents duplicate claims.
            $table->unique(['food_listing_id', 'recipient_id']);
            $table->index(['recipient_id', 'status']);
            $table->index(['food_listing_id', 'status']);
        });

        // The quantity actually granted to a recipient.
        Schema::create('allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('fulfillment_method', 20);
            $table->string('status', 24)->index();
            $table->timestamp('pickup_deadline')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('completed_at')->nullable()->index();
            // Impact snapshot written once at completion (keeps history stable
            // even if category factors change later).
            $table->unsignedInteger('meals_saved')->nullable();
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->decimal('co2_kg', 8, 2)->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'status']);
        });

        Schema::create('delivery_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('open')->index();
            $table->decimal('distance_km', 8, 2)->nullable(); // donor -> recipient
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedInteger('points_awarded')->default(0);
            $table->timestamps();

            $table->index(['rider_id', 'status']);
        });

        // Riders who declined a task are not offered it again.
        Schema::create('task_rejections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->unique(['delivery_task_id', 'rider_id']);
        });

        // Handover codes. The code is stored encrypted so its holder can
        // display it (as text and QR) while the verifier must type/scan it.
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 20);
            $table->foreignId('holder_id')->constrained('users')->cascadeOnDelete();
            $table->text('code');                  // encrypted cast
            $table->string('qr_token', 64)->unique(); // random token for QR links
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['allocation_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('task_rejections');
        Schema::dropIfExists('delivery_tasks');
        Schema::dropIfExists('allocations');
        Schema::dropIfExists('claims');
    }
};
