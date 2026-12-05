<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Only changed through App\Services\Verification\VerificationService. */
class GuideVerification extends Model
{
    /** The four photos a guide uploads, and their labels. */
    public const DOCUMENTS = [
        'id_front' => 'Personal ID card – front',
        'id_back' => 'Personal ID card – back',
        'licence_front' => 'Guide ID card (legitimacija) – front',
        'licence_back' => 'Guide ID card (legitimacija) – back',
    ];

    /** What the reviewer confirms during the video call. */
    public const CHECKLIST = [
        'face' => 'The face matches the personal ID',
        'card_shown' => 'The guide showed the physical guide card on camera',
        'name' => 'The name on the guide card matches the personal ID',
        'number' => 'The card number matches the typed number',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['phone_code_hash'];

    protected function casts(): array
    {
        return [
            'status' => VerificationStatus::class,
            'licence_expires_at' => 'date',
            'languages' => 'array',
            'documents' => 'array',
            'checklist' => 'array',
            'ministry_consent' => 'boolean',
            'ministry_confirmed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'phone_code_expires_at' => 'datetime',
            'phone_code_sent_at' => 'datetime',
            'reminder_60_sent_at' => 'datetime',
            'reminder_14_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function localCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'local_city_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function call(): HasOne
    {
        return $this->hasOne(VerificationCall::class, 'guide_id', 'user_id');
    }

    public function hasDocument(string $key): bool
    {
        return isset($this->documents[$key]);
    }

    /**
     * The automatic checks shown to the reviewer as ✓ / ✗.
     *
     * @return array<string, bool>
     */
    public function automaticChecks(): array
    {
        return [
            'E-mail verified' => $this->user->email_verified_at !== null,
            'Phone verified' => $this->user->phone_verified_at !== null,
            'Licence expiry date is in the future' => (bool) $this->licence_expires_at?->isFuture(),
            'Declaration accepted' => $this->user->consents->contains('type', 'guide_declaration'),
        ];
    }

    public function checklistComplete(): bool
    {
        return count(array_filter($this->checklist ?? [])) === count(self::CHECKLIST);
    }
}
