<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Identity / organization documents submitted for admin review.
        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 40); // nid, trade_license, ngo_registration…
            $table->string('document_number', 64)->nullable();
            $table->string('document_path');     // private disk
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 1000)->nullable();
            $table->timestamps();
        });

        // Two-way ratings between participants of one allocation.
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rater_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ratee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('score'); // 1..5
            $table->string('comment', 1000)->nullable();
            $table->timestamps();

            $table->unique(['allocation_id', 'rater_id', 'ratee_id']);
            $table->index('ratee_id');
        });

        Schema::create('fraud_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('food_listing_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('allocation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 30);
            $table->text('description');
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // Append-only audit trail of everything that happens to a donation
        // (donation / transaction history).
        Schema::create('donation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('allocation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 40);
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['food_listing_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_events');
        Schema::dropIfExists('fraud_reports');
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('verification_requests');
    }
};
