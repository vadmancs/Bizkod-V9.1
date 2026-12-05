<?php

namespace App\Enums;

/**
 * Where a guide is in the verification process (docs/guide-onboarding-spec.md §3).
 *
 *   registered → contact_verified → documents_uploaded → call_booked → verified
 *                                         ▲                   │
 *                                         └ needs_resubmission ┤
 *                                                              └▶ rejected
 *   verified → suspended (after a report) | licence_expired (expiry date passed)
 */
enum VerificationStatus: string
{
    case Registered = 'registered';
    case ContactVerified = 'contact_verified';
    case DocumentsUploaded = 'documents_uploaded';
    case CallBooked = 'call_booked';
    case Verified = 'verified';
    case NeedsResubmission = 'needs_resubmission';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case LicenceExpired = 'licence_expired';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::ContactVerified => 'Contact verified',
            self::DocumentsUploaded => 'Documents uploaded',
            self::CallBooked => 'Call booked',
            self::Verified => 'Verified',
            self::NeedsResubmission => 'New document needed',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
            self::LicenceExpired => 'Licence expired',
        };
    }

    /** Colour of the status chip. */
    public function tone(): string
    {
        return match ($this) {
            self::Verified => 'good',
            self::CallBooked, self::DocumentsUploaded, self::ContactVerified, self::Registered => 'wait',
            default => 'warn',
        };
    }

    /** From the booked call onward a guide may prepare a profile and draft tours. */
    public function canPrepare(): bool
    {
        return in_array($this, [self::CallBooked, self::Verified, self::NeedsResubmission, self::Suspended, self::LicenceExpired], true);
    }

    /** Waiting for a reviewer's decision. */
    public function isReviewable(): bool
    {
        return in_array($this, [self::DocumentsUploaded, self::CallBooked, self::NeedsResubmission], true);
    }
}
