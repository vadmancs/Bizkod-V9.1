<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Services\Chat\ChatService;

class ConversationPolicy
{
    public function __construct(private readonly ChatService $chat) {}

    /** Only the people in a chat can read it or write in it. */
    public function view(User $user, Conversation $conversation): bool
    {
        return $this->chat->isMember($conversation, $user);
    }
}
