<x-layout title="Audit log">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Audit log</h1>
    <p class="mb-4 text-mist">Every verification action, who did it and when. Entries cannot be changed or deleted – this is our proof of due diligence.</p>
    <x-review-nav />
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div><label class="label" for="q">Guide name</label><input class="input" id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80"></div>
        <div>
            <label class="label" for="action">Action</label>
            <select class="input" id="action" name="action">
                <option value="">All</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? null) === $action)>{{ Str::of($action)->replace('_', ' ')->ucfirst() }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-primary">Filter</button>
        <a class="btn" href="{{ route('review.audit') }}">Clear</a>
    </form>
    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-mist">
                <tr><th class="p-3">When</th><th class="p-3">Guide</th><th class="p-3">Action</th><th class="p-3">Status</th><th class="p-3">By</th><th class="p-3">Reason / note</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($entries as $entry)
                    <tr>
                        <td class="whitespace-nowrap p-3">{{ $entry->created_at->format('j M Y, H:i:s') }}</td>
                        <td class="p-3 font-semibold">{{ $entry->guide->name }}</td>
                        <td class="p-3">{{ Str::of($entry->action)->replace('_', ' ')->ucfirst() }}</td>
                        <td class="whitespace-nowrap p-3">{{ $entry->old_status ?? '–' }} → {{ $entry->new_status ?? '–' }}</td>
                        <td class="p-3">{{ $entry->actor?->name ?? 'system' }}</td>
                        <td class="p-3 text-mist">{{ $entry->note }}</td>
                    </tr>
                @empty
                    <tr><td class="p-6 text-mist" colspan="6">No entries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
</x-layout>
