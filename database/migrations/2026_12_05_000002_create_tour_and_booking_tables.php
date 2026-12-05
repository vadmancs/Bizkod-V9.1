<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('agency_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('city_id')->constrained();
            $table->string('title');
            $table->text('description');
            $table->string('type', 10)->index();            // private | group
            $table->unsignedSmallInteger('duration_minutes');
            // Money is stored in cents to avoid rounding errors.
            // Group tour: price per person. Private tour: price for the whole group.
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('max_group_size');
            $table->json('languages');
            $table->string('status', 10)->default('published')->index();  // draft | published
            $table->timestamps();
        });

        Schema::create('tour_stops', function (Blueprint $table) {
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('point_of_interest_id')->constrained('points_of_interest')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['tour_id', 'point_of_interest_id']);
        });

        // Fixed start times of a group tour.
        Schema::create('tour_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at')->index();
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('booked')->default(0);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tourist_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('people');
            $table->unsignedInteger('total_cents');
            $table->unsignedInteger('platform_fee_cents');
            $table->string('status', 12)->default('pending')->index();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('fee_cents');
            $table->string('status', 10);                    // held | released | refunded
            $table->string('gateway', 20);
            $table->string('reference')->unique();
            $table->timestamps();
        });

        // Event log the recommender learns from. Only written with the user's consent.
        Schema::create('interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('item');
            $table->string('action', 12);
            $table->smallInteger('weight');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'action']);
        });

        // Cached taste profile: one score per user and tag.
        Schema::create('user_tag_scores', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->float('score')->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->primary(['user_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        foreach (['user_tag_scores', 'interactions', 'payments', 'bookings', 'tour_slots', 'tour_stops', 'tours'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
