<x-layout title="Chat">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Chat</h1>
    <p class="mb-4 text-mist">
        @if (auth()->user()->isGuide())
            Private chats with your guests, and one group chat for every date of a group tour.
        @else
            Private chats with guides, and the group chat of every group tour you booked. To ask a guide a question, open a tour and press “Ask the guide”.
        @endif
    </p>

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
        @forelse ($conversations as $conversation)
            @php $last = $conversation->lastMessage; @endphp
            <a href="{{ route('chats.show', $conversation) }}" class="card card-link flex min-w-0 items-center gap-4 p-4">
                <span @class(['flex size-12 shrink-0 items-center justify-center rounded-full text-lg font-extrabold', $conversation->isGroup() ? 'bg-sun/15 text-sun' : 'cover-'.($conversation->id % 6).' text-white']) aria-hidden="true">
                    {{ $conversation->isGroup() ? '👥' : mb_substr($conversation->titleFor(auth()->user()), 0, 1) }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex min-w-0 items-center gap-2">
                        <span class="truncate font-bold">{{ $conversation->titleFor(auth()->user()) }}</span>
                        <span class="chip shrink-0">{{ $conversation->isGroup() ? 'Group' : 'Private' }}</span>
                    </span>
                    <span class="block truncate text-sm text-mist">
                        @if ($last)
                            {{ $last->sender_id === auth()->id() ? 'You' : \App\Services\Chat\ChatService::firstName($last->sender->name) }}: {{ Str::limit($last->body, 90) }}
                        @else
                            No messages yet.
                        @endif
                    </span>
                </span>
                <span class="shrink-0 text-right text-xs text-mist">
                    {{ $conversation->last_message_at?->isToday() ? $conversation->last_message_at->format('H:i') : $conversation->last_message_at?->format('j M') }}
                    @if ($conversation->unread_count > 0) <span class="nav-count mt-1 block w-fit ml-auto">{{ $conversation->unread_count }}</span> @endif
                </span>
            </a>
        @empty
            <div class="card p-6 text-mist xl:col-span-2">No chats yet.
                @unless (auth()->user()->isGuide()) <a class="link" href="{{ route('discover') }}">Find a tour</a> and ask the guide a question. @endunless
            </div>
        @endforelse
    </div>
</x-layout>
