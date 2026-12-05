<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tax and bank numbers are encrypted in the database. */
class PayoutDetail extends Model
{
    public const TYPES = [
        'sole_trader' => 'Registered sole trader (preduzetnik)',
        'association' => 'Through a guides\' association',
        'none' => 'Neither yet',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['pib' => 'encrypted', 'registration_number' => 'encrypted', 'bank_account' => 'encrypted', 'contract' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Can money be sent to this guide? */
    public function isComplete(): bool
    {
        return $this->type !== 'none' && $this->pib !== null && $this->bank_account !== null;
    }

    /** "160-…-00": only the bank code and the check digits are shown. */
    public function maskedAccount(): ?string
    {
        return $this->bank_account ? substr($this->bank_account, 0, 3).'-•••••••••••••-'.substr($this->bank_account, -2) : null;
    }
}
