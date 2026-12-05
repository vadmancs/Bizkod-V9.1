<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * "role" is deliberately NOT mass assignable: it is only ever set
     * explicitly in code, so a crafted form field can never grant a role.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'password', 'bio', 'username', 'phone'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'tourist'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'personalization_consent' => 'boolean',
        ];
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isGuide(): bool
    {
        return $this->role === UserRole::Guide;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isAgency(): bool
    {
        return $this->role === UserRole::Agency;
    }

    /** Admins and agencies review guide applications. */
    public function isReviewer(): bool
    {
        return $this->isAdmin() || $this->isAgency();
    }

    public function isTourist(): bool
    {
        return $this->role === UserRole::Tourist;
    }

    public function guideProfile(): HasOne
    {
        return $this->hasOne(GuideProfile::class);
    }

    /** Where this guide is in the verification process. */
    public function verification(): HasOne
    {
        return $this->hasOne(GuideVerification::class);
    }

    /** Only verified guides have tours that tourists can see and book. */
    public function isVerifiedGuide(): bool
    {
        // Asked with a query when the relation is not loaded, so it also works on lists of users.
        return $this->relationLoaded('verification')
            ? $this->verification?->status === VerificationStatus::Verified
            : $this->verification()->where('status', VerificationStatus::Verified)->exists();
    }

    public function verificationAudits(): HasMany
    {
        return $this->hasMany(VerificationAudit::class, 'guide_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function payoutDetail(): HasOne
    {
        return $this->hasOne(PayoutDetail::class);
    }

    /** Can this guide's earnings be sent, or are they held until payout details exist? */
    public function canBePaid(): bool
    {
        return (bool) ($this->relationLoaded('payoutDetail') ? $this->payoutDetail : $this->payoutDetail()->first())?->isComplete();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OutboxMessage::class)->latest('id');
    }

    /** Weekly working hours of a guide: weekday (1 = Monday) → row with starts / ends. */
    public function availabilities(): HasMany
    {
        return $this->hasMany(GuideAvailability::class);
    }

    public function daysOff(): HasMany
    {
        return $this->hasMany(GuideDayOff::class);
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'guide_id')->latest();
    }

    public function badgeApplications(): HasMany
    {
        return $this->hasMany(BadgeApplication::class, 'guide_id');
    }

    public function agency(): HasOne
    {
        return $this->hasOne(Agency::class);
    }

    /** Tours this user leads as a guide. */
    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class, 'guide_id');
    }

    /** Bookings this user made as a tourist. */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'tourist_id');
    }

    /** Bookings of this guide's tours. */
    public function guideBookings(): HasManyThrough
    {
        return $this->hasManyThrough(Booking::class, Tour::class, 'guide_id', 'tour_id');
    }

    /** How often this guide cancelled on tourists recently (shown as a warning; 3 blocks new bookings). */
    public function recentGuideCancellations(): int
    {
        return $this->guideBookings()
            ->where('cancelled_by', 'guide')
            ->where('cancelled_at', '>=', now()->subDays(config('booking.guide_cancellation_limit.days')))
            ->count();
    }

    /** Agency approval badges this guide holds. */
    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class, 'guide_id');
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class);
    }

    /** The cached taste profile (score per tag). */
    public function tagScores(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'user_tag_scores')->withPivot(['score', 'updated_at']);
    }
}
