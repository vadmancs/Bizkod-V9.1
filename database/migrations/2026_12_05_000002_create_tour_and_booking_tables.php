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
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');                              // planned end
            $table->unsignedSmallInteger('people');

            // Money, in cents. total = price + service fee. The guide receives "price".
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('service_fee_cents');
            $table->unsignedInteger('total_cents');

            $table->string('status', 12)->default('booked')->index();

            // Meeting point, copied at booking time so it cannot change silently later.
            $table->string('meeting_name');
            $table->decimal('meeting_lat', 9, 6);
            $table->decimal('meeting_lng', 9, 6);

            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->string('closed_by', 6)->nullable();               // qr | guide | auto
            $table->dateTime('complaint_deadline')->nullable()->index();
            $table->dateTime('objection_deadline')->nullable();
            $table->string('problem_flag', 20)->nullable();           // unresolved "there is a problem" report
            $table->string('cancelled_by', 8)->nullable();            // tourist | guide
            $table->dateTime('cancelled_at')->nullable();

            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');                  // charged to the tourist
            $table->unsignedInteger('refunded_cents')->default(0);    // sent back to the tourist
            $table->unsignedInteger('transferred_cents')->default(0); // sent on to the guide
            $table->string('status', 10);                             // held | settled
            $table->string('gateway', 20);
            $table->string('reference')->unique();
            $table->dateTime('settled_at')->nullable();
            $table->timestamps();
        });

        // Evidence log: every button press and every automatic step, with time and (if given) one GPS point.
        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30);
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->unsignedInteger('distance_m')->nullable();        // from the meeting point
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['booking_id', 'type']);
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('opened_by', 8);                           // tourist | system
            $table->string('reason', 20);
            $table->text('description')->nullable();
            $table->boolean('needs_admin')->default(false);
            $table->unsignedTinyInteger('offer_percent')->nullable(); // refund the guide offers
            $table->string('resolution', 10)->nullable();             // agreed | paid_out | partial | refunded
            $table->unsignedTinyInteger('refund_percent')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision_note', 1000)->nullable();
            $table->dateTime('resolved_at')->nullable();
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
        foreach (['user_tag_scores', 'interactions', 'disputes', 'booking_events', 'payments', 'bookings', 'tour_slots', 'tour_stops', 'tours'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
