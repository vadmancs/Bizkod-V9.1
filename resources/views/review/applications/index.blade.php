<x-layout title="Guide applications">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Guide verification</h1>
    <p class="mb-4 text-mist">
        @if (auth()->user()->isAdmin()) You see the applications of every city.
        @else You see the applications of guides in {{ auth()->user()->agency?->city?->name ?? 'your city (not set yet)' }}. @endif
    </p>
    <x-review-nav />

    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div>
            <label class="label" for="status">Status</label>
            <select class="input" id="status" name="status">
                <option value="">All</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }} ({{ $counts[$status->value] ?? 0 }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="city">City</label>
            <select class="input" id="city" name="city">
                <option value="">All</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(($filters['city'] ?? null) == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-primary">Filter</button>
        <a class="btn" href="{{ route('review.applications.index') }}">Clear</a>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-mist">
                <tr><th class="p-3">Guide</th><th class="p-3">City</th><th class="p-3">Status</th><th class="p-3">Submitted</th><th class="p-3">Video call</th><th class="p-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($applications as $application)
                    <tr>
                        <td class="p-3 font-semibold">{{ $application->user->name }}<br><span class="font-normal text-mist">{{ $application->user->email }}</span></td>
                        <td class="p-3">{{ $application->city?->name ?? '–' }}</td>
                        <td class="p-3"><span @class(['chip', 'chip-'.$application->status->tone()])>{{ $application->status->label() }}</span></td>
                        <td class="p-3">{{ $application->submitted_at?->format('j M Y, H:i') ?? '–' }}</td>
                        <td class="p-3">{{ $application->call?->starts_at->format('D j M, H:i') ?? '–' }}</td>
                        <td class="p-3 text-right"><a class="link" href="{{ route('review.applications.show', $application) }}">Open →</a></td>
                    </tr>
                @empty
                    <tr><td class="p-6 text-mist" colspan="6">No applications match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $applications->links() }}</div>
</x-layout>
