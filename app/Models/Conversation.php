<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A chat. Two kinds:
 *   private – exactly two people: one tourist and one guide;
 *   group   – one per date of a group tour: the guide and everybody booked on that date.
 * Created and written to only through App\Services\Chat\ChatService.
 */
class Conversation extends Model
{
    public const PRIVATE = 'private';

    public const GROUP = 'group';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guide_id');
    }

    public function tourist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tourist_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TourSlot::class, 'tour_slot_id');
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function isGroup(): bool
    {
        return $this->type === self::GROUP;
    }

    /** What the list and the page header call this chat, seen by $viewer. */
    public function titleFor(User $viewer): string
    {
        if ($this->isGroup()) {
            return 'Group: '.($this->tour?->title ?? 'tour').($this->slot ? ' · '.$this->slot->starts_at->format('D j M, H:i') : '');
        }

        return $viewer->id === $this->guide_id ? $this->tourist->name : $this->guide->name;
    }
}
