<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tour;
use App\Models\User;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Chat: private (one tourist + one guide) and one group chat per date of a group tour. */
class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request): View
    {
        return view('chats.index', ['conversations' => $this->chat->inbox($request->user())]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        Gate::authorize('view', $conversation);
        $conversation->load(['guide', 'tourist', 'tour', 'slot']);
        $this->chat->markRead($conversation, $request->user());

        // The newest 200 messages, oldest first.
        $messages = $conversation->messages()->reorder('id', 'desc')->with('sender')->limit(200)->get()->reverse()->values();

        return view('chats.show', [
            'conversation' => $conversation,
            'messages' => $messages->map(fn (Message $message) => $this->present($message, $conversation, $request->user())),
            'members' => $this->chat->members($conversation, $request->user()),
            'contactsHidden' => ! $conversation->isGroup() && ! $this->chat->haveBooked($conversation),
        ]);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $this->chat->send($conversation, $request->user(), $data['body']);

        return $request->expectsJson()
            ? response()->json(['message' => $this->present($message->load('sender'), $conversation, $request->user())])
            : redirect()->route('chats.show', $conversation);
    }

    /** JSON for the open chat page: messages that arrived after the last one it shows. */
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);
        $request->validate(['after' => ['nullable', 'integer', 'min:0']]);
        $after = $request->integer('after');   // 0 when the page does not say what it already has

        $messages = $conversation->messages()->where('id', '>', $after)->with('sender')->limit(100)->get();
        if ($messages->isNotEmpty()) {
            $this->chat->markRead($conversation, $request->user(), $messages->last()->id);
        }

        return response()->json(['messages' => $messages->map(fn (Message $message) => $this->present($message, $conversation, $request->user()))]);
    }

    /** A traveller asks a guide a question (from a tour page or a guide's page). */
    public function start(Request $request, User $guide): RedirectResponse
    {
        $data = $request->validate(['tour' => ['nullable', 'integer']]);
        $tour = isset($data['tour']) ? Tour::find($data['tour']) : null;

        return redirect()->route('chats.show', $this->chat->startAsTourist($request->user(), $guide, $tour));
    }

    /** The private chat of the two people on a booking. */
    public function forBooking(Booking $booking): RedirectResponse
    {
        Gate::authorize('participate', $booking);

        return redirect()->route('chats.show', $this->chat->forBooking($booking));
    }

    /** The group chat of a group tour date, for everybody booked on it and the guide. */
    public function group(Booking $booking): RedirectResponse
    {
        Gate::authorize('participate', $booking);
        abort_if($booking->tour_slot_id === null, 404);
        abort_if($booking->status === BookingStatus::Cancelled, 403, 'This booking was cancelled.');

        return redirect()->route('chats.show', $this->chat->groupFor($booking->slot));
    }

    /**
     * What the page gets about one message. Only names – never e-mail addresses.
     *
     * @return array<string, mixed>
     */
    private function present(Message $message, Conversation $conversation, User $viewer): array
    {
        $isGuide = $message->sender_id === $conversation->guide_id;

        return [
            'id' => $message->id,
            'mine' => $message->sender_id === $viewer->id,
            'name' => $isGuide || ! $conversation->isGroup() ? $message->sender->name : ChatService::firstName($message->sender->name),
            'guide' => $isGuide,
            'body' => $message->body,
            'time' => $message->created_at->format('H:i'),
            'day' => $message->created_at->isToday() ? 'Today' : $message->created_at->format('D j M'),
        ];
    }
}
