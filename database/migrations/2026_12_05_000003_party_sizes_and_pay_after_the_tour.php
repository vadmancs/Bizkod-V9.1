<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. A booking says how many adults, children and babies come; the guide sets
 *    how many adults and children a tour can take. Every tour price is per adult.
 * 2. The tourist's card is only charged when the tour is done. At booking the
 *    amount is reserved ("authorized"); at the end it is captured or released.
 * 3. The platform fee is paid by the guide, only for the people who really came.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            // price_cents is now always the price for ONE ADULT (also on private tours).
            // max_group_size stays as the sum of the two limits below.
            $table->unsignedSmallInteger('max_adults')->default(6);
            $table->unsignedSmallInteger('max_children')->default(4);
        });

        Schema::table('bookings', function (Blueprint $table) {
            // "people" stays as the head count (adults + children + babies).
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);
            $table->unsignedSmallInteger('babies')->default(0);
            // Adult price copied at booking time, so a later price change does not touch this booking.
            $table->unsignedInteger('unit_price_cents')->default(0);
            // Counted by the guide when the tour starts. NULL = the tour did not start for this booking.
            $table->unsignedSmallInteger('attended_adults')->nullable();
            $table->unsignedSmallInteger('attended_children')->nullable();
        });

        // The tourist pays exactly price_cents (no fee on top), so total_cents is gone.
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('total_cents'));
        // What the guide pays the platform out of the payout.
        Schema::table('bookings', fn (Blueprint $table) => $table->renameColumn('service_fee_cents', 'platform_fee_cents'));

        // amount_cents = reserved on the card. At the end: captured (really charged) + released (never charged).
        Schema::table('payments', fn (Blueprint $table) => $table->renameColumn('refunded_cents', 'released_cents'));
        Schema::table('payments', fn (Blueprint $table) => $table->unsignedInteger('captured_cents')->default(0));
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('captured_cents'));
        Schema::table('payments', fn (Blueprint $table) => $table->renameColumn('released_cents', 'refunded_cents'));
        Schema::table('bookings', fn (Blueprint $table) => $table->renameColumn('platform_fee_cents', 'service_fee_cents'));
        Schema::table('bookings', fn (Blueprint $table) => $table->unsignedInteger('total_cents')->default(0));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['adults', 'children', 'babies', 'unit_price_cents', 'attended_adults', 'attended_children']));
        Schema::table('tours', fn (Blueprint $table) => $table->dropColumn(['max_adults', 'max_children']));
    }
};
