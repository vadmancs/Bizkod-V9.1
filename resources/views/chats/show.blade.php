<x-layout :title="$conversation->titleFor(auth()->user())">
    @php $me = auth()->user(); @endphp
    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section class="card flex flex-col">
            <header class="border-b border-line p-5">
                <a class="link text-sm" href="{{ route('chats.index') }}">← All chats</a>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ $conversation->titleFor($me) }}</h1>
                <p class="text-sm text-mist">
                    {{ $conversation->isGroup() ? 'Group chat: the guide and everybody booked on this date.' : 'Private chat: only you two can read it.' }}
                    @if ($conversation->tour) About <a class="link" href="{{ route('tours.show', $conversation->tour) }}">{{ $conversation->tour->title }}</a>. @endif
                </p>
            </header>

            {{-- chat.js asks for new messages every few seconds and adds them here (as text, never as HTML). --}}
            <ol id="chat-log" class="chat-log" aria-live="polite"
                data-poll-url="{{ route('chats.poll', $conversation) }}" data-last-id="{{ $messages->last()['id'] ?? 0 }}">
                @forelse ($messages as $message)
                    <li @class(['chat-row', 'chat-row-mine' => $message['mine']]) data-id="{{ $message['id'] }}">
                        <div @class(['chat-bubble', 'chat-bubble-mine' => $message['mine'], 'chat-bubble-guide' => $message['guide'] && ! $message['mine']])>
                            @unless ($message['mine'])
                                <p class="chat-name">{{ $message['name'] }} @if ($message['guide'] && $conversation->isGroup()) <span class="chip">guide</span> @endif</p>
                            @endunless
                            <p class="whitespace-pre-line break-words">{{ $message['body'] }}</p>
                            <p class="chat-time">{{ $message['day'] }} · {{ $message['time'] }}</p>
                        </div>
                    </li>
                @empty
                    <li class="chat-empty" data-empty>No messages yet. Say hello!</li>
                @endforelse
            </ol>

            <form id="chat-form" method="POST" action="{{ route('chats.send', $conversation) }}" class="flex items-end gap-2 border-t border-line p-4">
                @csrf
                <label class="sr-only" for="chat-body">Your message</label>
                <textarea class="input flex-1" id="chat-body" name="body" rows="2" maxlength="2000" placeholder="Write a message…" required autofocus></textarea>
                <button class="btn btn-primary">Send</button>
            </form>
            @if ($contactsHidden)
                <p class="px-4 pb-4 text-xs text-mist">Phone numbers, e-mail addresses and links are hidden until you have a booking together. Booking through the site is what protects your money and gives you our help if something goes wrong.</p>
            @endif
        </section>

        <aside class="card space-y-3 p-5 text-sm">
            <h2 class="panel-title">{{ $conversation->isGroup() ? 'In this chat ('.$members->count().')' : 'In this chat' }}</h2>
            <ul class="space-y-2">
                @foreach ($members as $member)
                    <li class="flex items-center gap-2">
                        <span class="cover-{{ $member['id'] % 6 }} flex size-8 items-center justify-center rounded-full text-sm font-bold text-white" aria-hidden="true">{{ mb_substr($member['name'], 0, 1) }}</span>
                        <span class="font-semibold">{{ $member['name'] }}{{ $member['id'] === $me->id ? ' (you)' : '' }}</span>
                        @if ($member['note']) <span class="text-mist">· {{ $member['note'] }}</span> @endif
                    </li>
                @endforeach
            </ul>
            @if ($conversation->isGroup())
                <p class="border-t border-line pt-3 text-mist">Other travellers see only your first name. Who cancels the booking leaves the chat.</p>
                @if ($conversation->slot)
                    <p class="text-mist">Tour starts {{ $conversation->slot->starts_at->format('l j F, H:i') }}.</p>
                @endif
            @else
                <p class="border-t border-line pt-3 text-mist">Our team can read a chat only when one of you opens a dispute about a booking.</p>
            @endif
        </aside>
    </div>
</x-layout>
