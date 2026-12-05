<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. The platform works in Serbia only. The "country" level becomes the
 *    region inside Serbia (Vojvodina, Belgrade, …), so "where?" is still a filter.
 * 2. Chat: private conversations (one tourist + one guide) and one group
 *    conversation per date of a group tour.
 * 3. A guide can answer a review.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. countries → regions ────────────────────────────────────────
        Schema::table('countries', fn (Blueprint $table) => $table->dropUnique('countries_code_unique'));
        Schema::table('countries', fn (Blueprint $table) => $table->dropColumn('code'));
        Schema::table('cities', fn (Blueprint $table) => $table->dropForeign(['country_id']));
        Schema::rename('countries', 'regions');
        Schema::table('cities', fn (Blueprint $table) => $table->renameColumn('country_id', 'region_id'));
        Schema::table('cities', fn (Blueprint $table) => $table->foreign('region_id')->references('id')->on('regions')->cascadeOnDelete());

        // ── 2. Chat ───────────────────────────────────────────────────────
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);                                             // private | group
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            // Private: the one tourist. Group: empty – the members are the people booked on the date.
            $table->foreignId('tourist_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('tour_slot_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete(); // what the chat is about
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['guide_id', 'tourist_id']);     // one private chat per pair
            $table->unique('tour_slot_id');                 // one group chat per date
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 2000);
            // True when phone numbers, e-mails or links were hidden (before a booking exists).
            $table->boolean('contact_hidden')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->index(['conversation_id', 'id']);
        });

        // How far each person has read each conversation (for the "unread" number).
        Schema::create('conversation_reads', function (Blueprint $table) {
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->default(0);
            $table->primary(['conversation_id', 'user_id']);
        });

        // ── 3. Reviews: the guide's public answer ─────────────────────────
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('reply', 1000)->nullable();
            $table->timestamp('replied_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn(['reply', 'replied_at']));
        Schema::dropIfExists('conversation_reads');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');

        Schema::table('cities', fn (Blueprint $table) => $table->dropForeign(['region_id']));
        Schema::table('cities', fn (Blueprint $table) => $table->renameColumn('region_id', 'country_id'));
        Schema::rename('regions', 'countries');
        Schema::table('cities', fn (Blueprint $table) => $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete());
        Schema::table('countries', fn (Blueprint $table) => $table->string('code', 2)->nullable());
    }
};
