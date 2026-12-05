<x-layout title="Notifications">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Notifications</h1>
    <p class="mb-4 text-mist">A copy of every e-mail and SMS we sent you. In this demo no real e-mail or SMS leaves the server.</p>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($messages as $message)
            <article @class(['card space-y-2 p-5', 'border-sun/40' => $message->read_at === null])>
                <p class="text-xs font-semibold uppercase tracking-wide text-mist">{{ $message->channel === 'sms' ? '💬 SMS' : '✉️ E-mail' }} · {{ $message->created_at->format('j M, H:i') }} @if ($message->read_at === null) <span class="chip chip-good">new</span> @endif</p>
                <h2 class="font-bold">{{ $message->subject }}</h2>
                <p class="whitespace-pre-line text-sm text-paper/85">{{ $message->body }}</p>
                @if ($message->action_url)
                    <a class="btn btn-primary" href="{{ $message->action_url }}" @if (! Str::startsWith($message->action_url, url('/'))) target="_blank" rel="noopener noreferrer" @endif>{{ $message->action_label }}</a>
                @endif
            </article>
        @empty
            <div class="card p-6 text-mist">No messages yet.</div>
        @endforelse
    </div>
</x-layout>
