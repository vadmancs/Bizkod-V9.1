<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guide registration and verification (docs/guide-onboarding-spec.md), the
 * guide's calendar, payout details, reviews, reports and agency badge requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->timestamp('phone_verified_at')->nullable();
        });

        Schema::table('agencies', fn (Blueprint $table) => $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete());

        // One row per guide: where they are in the verification process.
        Schema::create('guide_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('registered')->index();
            $table->string('licence_number', 40)->nullable();
            $table->date('licence_expires_at')->nullable()->index();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->json('languages')->nullable();
            $table->foreignId('local_city_id')->nullable()->constrained('cities')->nullOnDelete();   // "local guide" licence
            $table->boolean('ministry_consent')->default(false);
            $table->timestamp('ministry_confirmed_at')->nullable();
            // Uploaded photos: {"id_front": {"path": "...", "mime": "image/png"}, ...}. Deleted after the decision.
            $table->json('documents')->nullable();
            $table->string('resubmit_document', 20)->nullable();
            $table->string('resubmit_message', 500)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->json('checklist')->nullable();          // ticked by the reviewer during the call
            $table->text('notes')->nullable();              // internal
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            // Phone check: only a hash of the 6-digit code is stored.
            $table->string('phone_code_hash')->nullable();
            $table->timestamp('phone_code_expires_at')->nullable();
            $table->timestamp('phone_code_sent_at')->nullable();
            $table->timestamp('reminder_60_sent_at')->nullable();
            $table->timestamp('reminder_14_sent_at')->nullable();
            $table->timestamps();
        });

        // Proof of what somebody agreed to: which text version, when, from which address.
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('version', 20);
            $table->timestamp('accepted_at');
            $table->string('ip', 45)->nullable();
            $table->unique(['user_id', 'type', 'version']);
        });

        // Read-only log of every verification action: our proof of due diligence.
        Schema::create('verification_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->index();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // When a reviewer (admin or agency) can take 5-minute verification calls.
        Schema::create('call_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');         // 1 = Monday … 7 = Sunday
            $table->string('starts', 5);                    // "15:00"
            $table->string('ends', 5);
        });
        Schema::create('call_blocked_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unique(['user_id', 'day']);
        });
        Schema::create('verification_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->unique()->constrained('users')->cascadeOnDelete();   // one open call per guide
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->string('room', 60);
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['host_id', 'starts_at']);       // a slot can be taken only once
        });

        // How the guide gets paid. Needed before the first payout, not before verification.
        Schema::create('payout_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('type', 15);                     // sole_trader | association | none
            $table->string('business_name')->nullable();
            $table->text('pib')->nullable();                // encrypted
            $table->text('registration_number')->nullable(); // encrypted
            $table->text('bank_account')->nullable();       // encrypted
            $table->json('contract')->nullable();           // encrypted file of the guide–association contract
            $table->timestamps();
        });
        Schema::table('payments', function (Blueprint $table) {
            // The guide's share is calculated but not sent until payout details exist.
            $table->boolean('payout_held')->default(false)->index();
            $table->timestamp('paid_out_at')->nullable();
        });

        // In-app copy of every e-mail and SMS (the demo sends no real messages).
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 5)->default('email');
            $table->string('subject');
            $table->text('body');
            $table->string('action_url', 600)->nullable();
            $table->string('action_label', 60)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // When the guide works: weekly hours and days off. Private tours can only be booked inside them.
        Schema::create('guide_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->string('starts', 5);
            $table->string('ends', 5);
            $table->unique(['user_id', 'weekday']);
        });
        Schema::create('guide_days_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unique(['user_id', 'day']);
        });

        Schema::table('tour_stops', fn (Blueprint $table) => $table->unsignedSmallInteger('minutes')->nullable());   // planned time at the stop
        Schema::table('tours', function (Blueprint $table) {
            $table->string('included', 500)->nullable();
            $table->string('not_included', 500)->nullable();
        });
        Schema::table('guide_profiles', function (Blueprint $table) {
            $table->json('photo')->nullable();              // public profile photo {"path", "mime"}
            $table->timestamp('terms_accepted_at')->nullable();
        });

        // A review is only possible after a tour that really took place.
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tourist_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('guide_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 20);
            $table->string('description', 1000)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['reporter_id', 'booking_id']);
        });

        // A guide asks an agency for its badge; the agency says yes or no.
        Schema::create('badge_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('pending')->index();   // pending | approved | rejected
            $table->string('message', 500)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['guide_id', 'agency_id']);
        });
    }

    public function down(): void
    {
        foreach (['badge_applications', 'guide_reports', 'reviews', 'guide_days_off', 'guide_availabilities', 'outbox_messages', 'payout_details',
            'verification_calls', 'call_blocked_days', 'call_availabilities', 'verification_audits', 'consents', 'guide_verifications'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('guide_profiles', fn (Blueprint $table) => $table->dropColumn(['photo', 'terms_accepted_at']));
        Schema::table('tours', fn (Blueprint $table) => $table->dropColumn(['included', 'not_included']));
        Schema::table('tour_stops', fn (Blueprint $table) => $table->dropColumn('minutes'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['payout_held', 'paid_out_at']));
        Schema::table('agencies', fn (Blueprint $table) => $table->dropConstrainedForeignId('city_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['username', 'phone', 'phone_verified_at']));
    }
};
