<?php

namespace App\Services\Verification;

use App\Enums\VerificationStatus as Status;
use App\Exceptions\VerificationException;
use App\Models\GuideVerification;
use App\Models\User;
use App\Models\VerificationAudit;
use App\Models\VerificationCall;
use App\Services\DocumentVault;
use App\Services\Outbox;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The guide verification process (docs/guide-onboarding-spec.md).
 *
 * Every status change goes through transition(), which also writes the audit
 * log. Nothing else in the app changes a verification's status.
 */
class VerificationService
{
    public function __construct(
        private readonly Outbox $outbox,
        private readonly DocumentVault $vault,
        private readonly CallSlots $slots,
    ) {}

    // ─────────────────────── the guide's steps ───────────────────────

    /**
     * Page 1: the account exists. Remember what was agreed to and send the e-mail link.
     *
     * @param  list<string>  $consents  types from config('verification.texts')
     */
    public function start(User $guide, array $consents, ?string $ip): GuideVerification
    {
        return DB::transaction(function () use ($guide, $consents, $ip) {
            foreach ($consents as $type) {
                $this->recordConsent($guide, $type, $ip);
            }

            $verification = $guide->verification()->create([
                'status' => Status::Registered,
                'ministry_consent' => in_array('ministry_consent', $consents, true),
            ]);
            $this->audit($verification, null, 'registered', null, Status::Registered);
            $this->sendEmailLink($guide);

            return $verification;
        });
    }

    public function recordConsent(User $user, string $type, ?string $ip): void
    {
        $user->consents()->firstOrCreate(
            ['type' => $type, 'version' => config("verification.texts.{$type}")],
            ['accepted_at' => now(), 'ip' => $ip],
        );
    }

    public function sendEmailLink(User $guide): void
    {
        $link = URL::temporarySignedRoute('guide.verification.email', now()->addHours(config('verification.email_link_hours')), [
            'user' => $guide->id, 'hash' => sha1($guide->email),
        ]);

        $this->outbox->email($guide, 'Confirm your e-mail address', "Hello {$guide->name},\nplease confirm that this is your e-mail address. The link works for ".config('verification.email_link_hours').' hours.', $link, 'Confirm my e-mail');
    }

    public function confirmEmail(User $guide): void
    {
        if ($guide->email_verified_at === null) {
            $guide->forceFill(['email_verified_at' => now()])->save();
        }
        $this->contactChecked($guide);
    }

    /**
     * Send a new 6-digit code by SMS. Only its hash is stored.
     * Returns the code so that the demo can show it on screen – there is no SMS provider.
     */
    public function sendPhoneCode(User $guide): string
    {
        $verification = $this->of($guide);
        $wait = config('verification.phone_resend_seconds');

        if ($verification->phone_code_sent_at?->gt(now()->subSeconds($wait))) {
            throw new VerificationException("Please wait {$wait} seconds before asking for a new code.");
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $verification->update([
            'phone_code_hash' => Hash::make($code),
            'phone_code_expires_at' => now()->addMinutes(config('verification.phone_code_minutes')),
            'phone_code_sent_at' => now(),
        ]);
        $this->outbox->sms($guide, "Your verification code is {$code}. It works for ".config('verification.phone_code_minutes').' minutes.');

        return $code;
    }

    public function confirmPhone(User $guide, string $code): void
    {
        $verification = $this->of($guide);

        if ($verification->phone_code_hash === null || $verification->phone_code_expires_at->isPast() || ! Hash::check($code, $verification->phone_code_hash)) {
            throw new VerificationException('That code is not correct or has expired. Ask for a new one.');
        }

        $guide->forceFill(['phone_verified_at' => now()])->save();
        $verification->update(['phone_code_hash' => null, 'phone_code_expires_at' => null]);   // a code works once
        $this->contactChecked($guide);
    }

    /**
     * Page 3: the four photos and the licence data. After "new document needed"
     * only the requested photo is replaced.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile>  $files  keyed like GuideVerification::DOCUMENTS
     */
    public function submitDocuments(User $guide, array $data, array $files): GuideVerification
    {
        return DB::transaction(function () use ($guide, $data, $files) {
            $verification = $this->locked($guide);
            $this->expect($verification, Status::ContactVerified, Status::DocumentsUploaded, Status::NeedsResubmission, Status::LicenceExpired);

            $documents = $verification->documents ?? [];
            foreach ($files as $key => $file) {
                $this->vault->delete($documents[$key] ?? null);
                $documents[$key] = $this->vault->store($file, "verification/{$guide->id}");
            }

            $required = $verification->status === Status::NeedsResubmission
                ? array_filter([$verification->resubmit_document])
                : array_keys(GuideVerification::DOCUMENTS);
            foreach ($required as $key) {
                if (! isset($files[$key]) && ($verification->status === Status::NeedsResubmission || ! isset($documents[$key]))) {
                    throw new VerificationException('Please upload: '.GuideVerification::DOCUMENTS[$key].'.');
                }
            }

            $verification->fill(['documents' => $documents, 'submitted_at' => now(), 'resubmit_document' => null, 'resubmit_message' => null]
                + array_intersect_key($data, array_flip(['licence_number', 'licence_expires_at', 'city_id', 'languages', 'local_city_id'])));

            if (! $verification->licence_expires_at?->isFuture()) {
                throw new VerificationException('The guide ID card has expired. Please enter a card that is still valid.');
            }

            // After a re-upload the reviewer can decide without a second call.
            $hadCall = $verification->status === Status::NeedsResubmission && $verification->call()->exists();
            if ($verification->status === Status::LicenceExpired) {
                $verification->call()->delete();   // a renewed licence is checked in a new call
            }

            $this->transition($verification, $hadCall ? Status::CallBooked : Status::DocumentsUploaded, $guide, 'documents_uploaded');

            return $verification;
        });
    }

    /** Page 4: pick one free 5-minute slot. Picking again reschedules (until 2 hours before). */
    public function bookCall(User $guide, CarbonInterface $startsAt): VerificationCall
    {
        try {
            return DB::transaction(function () use ($guide, $startsAt) {
                $verification = $this->locked($guide);
                $this->expect($verification, Status::DocumentsUploaded, Status::CallBooked);

                $old = $verification->call;
                if ($old !== null && $old->starts_at->isFuture() && ! $old->canReschedule()) {
                    throw new VerificationException('A call can be moved until '.config('verification.reschedule_hours').' hours before it starts.');
                }

                $hostId = $this->slots->hostAt($verification->city, $startsAt)
                    ?? throw new VerificationException('That time is no longer free. Please pick another one.');

                $old?->delete();
                $call = VerificationCall::create([
                    'guide_id' => $guide->id, 'host_id' => $hostId, 'starts_at' => $startsAt,
                    'room' => 'localoop-verify-'.Str::lower(Str::random(20)),   // unguessable room name
                ]);

                $this->transition($verification, Status::CallBooked, $guide, $old ? 'call_rescheduled' : 'call_booked', $startsAt->format('j M Y, H:i'));

                $when = $startsAt->format('l j F Y').' at '.$startsAt->format('H:i');
                $this->outbox->email($guide, 'Your verification call is booked', "Your 5-minute video call is on {$when}.\nPlease have your personal ID and your guide ID card (legitimacija) with you. You can move the call until ".config('verification.reschedule_hours').' hours before it starts.', $call->link(), 'Join the video call');
                $this->outbox->email($call->host, 'New verification call', "{$guide->name} booked a verification call on {$when}.", route('review.applications.show', $verification), 'Open the application');

                return $call;
            });
        } catch (UniqueConstraintViolationException) {
            throw new VerificationException('Somebody just took that time. Please pick another one.');
        }
    }

    // ─────────────────────── the reviewer's decisions ───────────────────────

    /**
     * @param  array<string, bool>  $checklist
     */
    public function saveReview(GuideVerification $verification, User $reviewer, array $checklist, ?string $notes): void
    {
        $verification->update([
            'checklist' => array_intersect_key($checklist, GuideVerification::CHECKLIST),
            'notes' => $notes,
        ]);
        $this->audit($verification, $reviewer, 'review_saved', $verification->status, $verification->status);
    }

    public function approve(GuideVerification $verification, User $reviewer): void
    {
        DB::transaction(function () use ($verification, $reviewer) {
            $verification = $this->locked($verification->user);
            $this->expect($verification, Status::DocumentsUploaded, Status::CallBooked);

            $failed = array_keys(array_filter($verification->automaticChecks(), fn (bool $ok) => ! $ok));
            if ($failed !== []) {
                throw new VerificationException('Cannot approve yet: '.implode(', ', $failed).'.');
            }
            if (! $verification->checklistComplete()) {
                throw new VerificationException('Tick and save all four checks from the video call before approving.');
            }

            $verification->fill(['decided_by' => $reviewer->id, 'decided_at' => now(), 'rejection_reason' => null]);
            $this->transition($verification, Status::Verified, $reviewer, 'approved');
            $this->forgetDocuments($verification);

            $this->outbox->email($verification->user, 'You\'re verified – your tours are now live', "Welcome, {$verification->user->name}! Your guide licence is confirmed. Published tours are now visible to travellers.", route('guide.tours.index'), 'Open my tours');
        });
    }

    public function reject(GuideVerification $verification, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($verification, $reviewer, $reason) {
            $verification = $this->locked($verification->user);
            $this->expect($verification, Status::DocumentsUploaded, Status::CallBooked, Status::NeedsResubmission);

            $verification->fill(['decided_by' => $reviewer->id, 'decided_at' => now(), 'rejection_reason' => $reason]);
            $this->transition($verification, Status::Rejected, $reviewer, 'rejected', $reason);
            $this->forgetDocuments($verification);
            $verification->call()->delete();

            $this->outbox->email($verification->user, 'Your guide application was not approved', "We could not approve your application.\nReason: {$reason}");
        });
    }

    public function askForDocument(GuideVerification $verification, User $reviewer, string $document, string $message): void
    {
        DB::transaction(function () use ($verification, $reviewer, $document, $message) {
            $verification = $this->locked($verification->user);
            $this->expect($verification, Status::DocumentsUploaded, Status::CallBooked);

            $verification->fill(['resubmit_document' => $document, 'resubmit_message' => $message]);
            $this->transition($verification, Status::NeedsResubmission, $reviewer, 'asked_for_document', GuideVerification::DOCUMENTS[$document].': '.$message);

            $this->outbox->email($verification->user, 'Please upload one document again', 'We need a new photo of: '.GuideVerification::DOCUMENTS[$document].".\n{$message}", route('guide.verification.show'), 'Upload it now');
        });
    }

    /** The optional "Confirmed by the Ministry" badge – only with the guide's consent. */
    public function confirmByMinistry(GuideVerification $verification, User $reviewer): void
    {
        if (! $verification->ministry_consent) {
            throw new VerificationException('This guide did not consent to the check with the Ministry.');
        }
        $this->expect($verification, Status::Verified);

        $verification->update(['ministry_confirmed_at' => now()]);
        $this->audit($verification, $reviewer, 'ministry_confirmed', Status::Verified, Status::Verified);
    }

    /** Hides the guide's tours at once. $reviewer is null when a tourist's report triggered it. */
    public function suspend(GuideVerification $verification, ?User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($verification, $reviewer, $reason) {
            $verification = $this->locked($verification->user);
            if ($verification->status !== Status::Verified) {
                return;   // nothing to hide
            }
            $this->transition($verification, Status::Suspended, $reviewer, 'suspended', $reason);
            $this->outbox->email($verification->user, 'Your account is suspended', "Your tours are hidden while we look at a report.\nReason: {$reason}");
        });
    }

    public function reinstate(GuideVerification $verification, User $reviewer, ?string $note): void
    {
        DB::transaction(function () use ($verification, $reviewer, $note) {
            $verification = $this->locked($verification->user);
            $this->expect($verification, Status::Suspended);

            if (! $verification->licence_expires_at?->isFuture()) {
                throw new VerificationException('The licence has expired in the meantime. The guide has to upload a new one.');
            }
            $this->transition($verification, Status::Verified, $reviewer, 'reinstated', $note);
            $this->outbox->email($verification->user, 'Your account is active again', 'The report was reviewed and your tours are visible again.');
        });
    }

    // ─────────────────────── daily and timed jobs ───────────────────────

    /** Expiry date passed → tours hidden until a new licence is verified. */
    public function expireLicences(): int
    {
        $expired = GuideVerification::where('status', Status::Verified)->whereDate('licence_expires_at', '<', today())->with('user')->get();

        foreach ($expired as $verification) {
            DB::transaction(function () use ($verification) {
                $this->transition($verification, Status::LicenceExpired, null, 'licence_expired');
                $this->outbox->email($verification->user, 'Your guide licence has expired', 'Your tours are hidden until you upload your new guide ID card and we confirm it.', route('guide.verification.show'), 'Upload the new card');
            });
        }

        return $expired->count();
    }

    /** One reminder 60 days and one 14 days before the licence expires. */
    public function sendLicenceReminders(): int
    {
        $sent = 0;
        foreach (config('verification.licence_reminder_days') as $days) {
            $column = "reminder_{$days}_sent_at";
            $due = GuideVerification::where('status', Status::Verified)->whereNull($column)
                ->whereBetween('licence_expires_at', [today(), today()->addDays($days)])->with('user')->get();

            foreach ($due as $verification) {
                $this->outbox->email($verification->user, 'Your guide licence expires soon', 'Your guide ID card expires on '.$verification->licence_expires_at->format('j F Y').'. Upload the new card before that day so your tours stay visible.');
                $verification->update([$column => now()]);
                $sent++;
            }
        }

        return $sent;
    }

    /** One hour before the call. */
    public function sendCallReminders(): int
    {
        $calls = VerificationCall::whereNull('reminded_at')
            ->whereBetween('starts_at', [now(), now()->addMinutes(config('verification.call_reminder_minutes'))])->with('guide')->get();

        foreach ($calls as $call) {
            $this->outbox->email($call->guide, 'Your verification call starts soon', 'Your video call starts at '.$call->starts_at->format('H:i').'. Have your personal ID and guide ID card ready.', $call->link(), 'Join the video call');
            $call->update(['reminded_at' => now()]);
        }

        return $calls->count();
    }

    // ───────────────────────────── internals ─────────────────────────────

    /** E-mail and phone both confirmed → the guide may upload documents. */
    private function contactChecked(User $guide): void
    {
        $guide = $guide->fresh();   // e-mail and phone are confirmed in different requests
        $verification = $this->of($guide);

        if ($verification->status === Status::Registered && $guide->email_verified_at !== null && $guide->phone_verified_at !== null) {
            $this->transition($verification, Status::ContactVerified, $guide, 'contact_verified');
        }
    }

    /** Data minimisation: after the decision the ID photos are deleted; only the result stays. */
    private function forgetDocuments(GuideVerification $verification): void
    {
        foreach ($verification->documents ?? [] as $document) {
            $this->vault->delete($document);
        }
        $verification->update(['documents' => null]);
        $this->audit($verification, null, 'documents_deleted', $verification->status, $verification->status);
    }

    private function transition(GuideVerification $verification, Status $to, ?User $actor, string $action, ?string $note = null): void
    {
        $from = $verification->status;
        $verification->status = $to;
        $verification->save();

        $this->audit($verification, $actor, $action, $from, $to, $note);
    }

    private function audit(GuideVerification $verification, ?User $actor, string $action, ?Status $from, ?Status $to, ?string $note = null): void
    {
        VerificationAudit::create([
            'guide_id' => $verification->user_id, 'actor_id' => $actor?->id, 'action' => $action,
            'old_status' => $from?->value, 'new_status' => $to?->value, 'note' => $note ? Str::limit($note, 480) : null,
            'created_at' => now(),
        ]);
    }

    private function expect(GuideVerification $verification, Status ...$allowed): void
    {
        if (! in_array($verification->status, $allowed, true)) {
            throw new VerificationException("That is not possible while the application is \"{$verification->status->label()}\".");
        }
    }

    private function of(User $guide): GuideVerification
    {
        return $guide->verification()->first() ?? throw new VerificationException('This account has no guide application.');
    }

    /** Re-read with a row lock, so two decisions at the same moment cannot both win. */
    private function locked(User $guide): GuideVerification
    {
        return GuideVerification::where('user_id', $guide->id)->lockForUpdate()->first()
            ?? throw new VerificationException('This account has no guide application.');
    }
}
