<?php

namespace App\Services\Chat;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tour;
use App\Models\TourSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Chat between tourists and guides.
 *
 *  - A private chat has exactly two people: one tourist and one guide. A
 *    tourist can open one with any verified guide (to ask before booking);
 *    a guide can only write first to a tourist who booked with them.
 *  - A group chat belongs to one date of a group tour. Its members are not
 *    stored: whoever has a booking on that date (not cancelled) is in, plus
 *    the guide. Cancelling the booking closes the door again.
 *  - Before the two have a booking together, phone numbers, e-mail addresses
 *    and links are removed from private messages, so that the deal stays on
 *    the platform (where the payment and the dispute rules protect both).
 */
class ChatService
{
    public const HIDDEN = '[contact details are hidden until a booking is made]';

    // ─────────────────────── opening a chat ───────────────────────

    /** A tourist writes to a guide, usually from a tour page. */
    public function startAsTourist(User $tourist, User $guide, ?Tour $about = null): Conversation
    {
        if (! $tourist->isTourist()) {
            throw new BookingException('Only travellers can start a chat with a guide.');
        }
        if (! $guide->isGuide() || ! $guide->isVerifiedGuide()) {
            throw new BookingException('This guide cannot be contacted at the moment.');
        }
        if ($about !== null && $about->guide_id !== $guide->id) {
            $about = null;
        }

        return $this->privateBetween($tourist, $guide, $about);
    }

    /** The private chat of the two people on a booking (either of them may open it). */
    public function forBooking(Booking $booking): Conversation
    {
        return $this->privateBetween($booking->tourist, $booking->tour->guide, $booking->tour);
    }

    /** The group chat of one date of a group tour. */
    public function groupFor(TourSlot $slot): Conversation
    {
        return Conversation::firstOrCreate(
            ['tour_slot_id' => $slot->id],
            ['type' => Conversation::GROUP, 'guide_id' => $slot->tour->guide_id, 'tour_id' => $slot->tour_id],
        );
    }

    private function privateBetween(User $tourist, User $guide, ?Tour $about): Conversation
    {
        return Conversation::firstOrCreate(
            ['guide_id' => $guide->id, 'tourist_id' => $tourist->id],
            ['type' => Conversation::PRIVATE, 'tour_id' => $about?->id],
        );
    }

    // ─────────────────────── who is in ───────────────────────

    public function isMember(Conversation $conversation, User $user): bool
    {
        if ($user->id === $conversation->guide_id) {
            return true;
        }

        return $conversation->isGroup()
            ? $this->activeBookings($conversation)->where('tourist_id', $user->id)->exists()
            : $user->id === $conversation->tourist_id;
    }

    /**
     * The people in a chat, for the page header. In a group, other travellers
     * are shown with their first name only, and only the guide sees how many
     * people each of them booked for.
     *
     * @return Collection<int, array{id: int, name: string, guide: bool, note: ?string}>
     */
    public function members(Conversation $conversation, User $viewer): Collection
    {
        $guide = ['id' => $conversation->guide_id, 'name' => $conversation->guide->name, 'guide' => true, 'note' => 'guide'];

        if (! $conversation->isGroup()) {
            return collect([$guide, ['id' => $conversation->tourist_id, 'name' => $conversation->tourist->name, 'guide' => false, 'note' => null]]);
        }

        return $this->activeBookings($conversation)->with('tourist')->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->tourist_id, 'name' => self::firstName($booking->tourist->name), 'guide' => false,
                'note' => $viewer->id === $conversation->guide_id ? $booking->party()->label() : null,
            ])
            ->prepend($guide);
    }

    public static function firstName(string $name): string
    {
        return explode(' ', trim($name))[0];
    }

    private function activeBookings(Conversation $conversation): Builder
    {
        return Booking::where('tour_slot_id', $conversation->tour_slot_id)->where('status', '!=', BookingStatus::Cancelled);
    }

    // ─────────────────────── messages ───────────────────────

    public function send(Conversation $conversation, User $sender, string $body): Message
    {
        if (! $this->isMember($conversation, $sender)) {
            throw new BookingException('You are not part of this chat.');
        }

        $body = trim($body);
        $hidden = false;
        if (! $conversation->isGroup() && ! $this->haveBooked($conversation)) {
            [$body, $hidden] = $this->hideContacts($body);
        }

        return DB::transaction(function () use ($conversation, $sender, $body, $hidden) {
            $message = $conversation->messages()->create(['sender_id' => $sender->id, 'body' => $body, 'contact_hidden' => $hidden, 'created_at' => now()]);
            $conversation->update(['last_message_at' => $message->created_at]);
            $this->markRead($conversation, $sender, $message->id);

            return $message;
        });
    }

    /** Do the two people of a private chat have a booking together (not cancelled)? */
    public function haveBooked(Conversation $conversation): bool
    {
        return Booking::where('tourist_id', $conversation->tourist_id)
            ->where('status', '!=', BookingStatus::Cancelled)
            ->whereRelation('tour', 'guide_id', $conversation->guide_id)
            ->exists();
    }

    /**
     * Replace e-mail addresses, links and phone numbers.
     *
     * @return array{0: string, 1: bool} the cleaned text, and whether something was removed
     */
    public function hideContacts(string $body): array
    {
        $clean = preg_replace([
            '/[\w.+-]+\s*(?:@|\(at\)|\[at\])\s*[\w-]+(?:\s*(?:\.|\(dot\))\s*[\w-]+)+/iu',   // e-mail, also "name (at) mail (dot) com"
            '/\b(?:https?:\/\/|www\.)\S+/iu',                                                // links
            '/(?:\+|00)?\d(?:[\s().\/-]*\d){6,}/u',                                          // 7 or more digits: a phone number
        ], self::HIDDEN, $body) ?? $body;

        return [$clean, $clean !== $body];
    }

    // ─────────────────────── read / unread ───────────────────────

    public function markRead(Conversation $conversation, User $user, ?int $upTo = null): void
    {
        $upTo ??= (int) $conversation->messages()->max('id');

        DB::table('conversation_reads')->updateOrInsert(
            ['conversation_id' => $conversation->id, 'user_id' => $user->id],
            ['last_read_message_id' => $upTo],
        );
    }

    /**
     * The chats of a user, newest first, each with the number of unread messages.
     *
     * @return Collection<int, Conversation>
     */
    public function inbox(User $user): Collection
    {
        return $this->visibleTo($user)
            ->with(['guide', 'tourist', 'tour', 'slot', 'lastMessage.sender'])
            ->withCount(['messages as unread_count' => fn (Builder $q) => $this->unread($q, $user)])
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->limit(100)->get();
    }

    public function unreadCount(User $user): int
    {
        return Message::whereIn('conversation_id', $this->visibleTo($user)->select('id'))
            ->where(fn (Builder $q) => $this->unread($q, $user))
            ->count();
    }

    /** Every chat the user is a member of. */
    private function visibleTo(User $user): Builder
    {
        return Conversation::query()->where(fn (Builder $q) => $q
            ->where('guide_id', $user->id)
            ->orWhere('tourist_id', $user->id)
            ->orWhereIn('tour_slot_id', Booking::where('tourist_id', $user->id)->where('status', '!=', BookingStatus::Cancelled)->whereNotNull('tour_slot_id')->select('tour_slot_id')));
    }

    /** Messages from other people that are newer than what the user has read. */
    private function unread(Builder $messages, User $user): void
    {
        $messages->where('sender_id', '!=', $user->id)->whereRaw(
            'messages.id > COALESCE((SELECT last_read_message_id FROM conversation_reads WHERE conversation_reads.conversation_id = messages.conversation_id AND conversation_reads.user_id = ?), 0)',
            [$user->id],
        );
    }
}
