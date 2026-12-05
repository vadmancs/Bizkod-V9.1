@use('App\Support\Money')
<x-layout title="Disputes">
    <h1 class="mb-4 text-2xl font-extrabold tracking-tight">Disputes</h1>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card p-5">
                <p class="text-3xl font-extrabold tabular-nums">{{ number_format($value) }}</p>
                <p class="text-sm text-stone-500">{{ $label }}</p>
            </div>
        @endforeach
    </div>

    <h2 class="panel-title mb-2">Waiting for a decision ({{ $open->count() }})</h2>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($open as $dispute)
            <a href="{{ route('admin.disputes.show', $dispute) }}" class="card flex flex-col gap-2 p-5 transition hover:shadow-md">
                <div class="flex flex-wrap gap-2">
                    @if ($dispute->needs_admin) <span class="chip chip-warn">Needs a person now</span> @else <span class="chip chip-wait">Parties may still agree</span> @endif
                    <span class="chip">{{ Money::format($dispute->booking->price_cents) }}</span>
                </div>
                <h3 class="font-bold">{{ $dispute->reason->label() }}</h3>
                <p class="text-sm text-stone-600">{{ $dispute->booking->tour->title }}</p>
                <p class="text-sm text-stone-500">{{ $dispute->booking->tourist->name }} ↔ {{ $dispute->booking->tour->guide->name }} · opened {{ $dispute->created_at->diffForHumans() }}</p>
                <p class="mt-auto text-sm text-teal-800 underline">Review evidence →</p>
            </a>
        @empty
            <p class="text-stone-500">No open disputes. 🎉</p>
        @endforelse
    </div>

    <h2 class="panel-title mt-8 mb-2">Recently closed</h2>
    <div class="card divide-y divide-stone-200">
        @forelse ($resolved as $dispute)
            <a href="{{ route('admin.disputes.show', $dispute) }}" class="flex flex-wrap items-center gap-3 p-4 text-sm hover:bg-stone-50">
                <span class="chip">{{ Str::of($dispute->resolution)->replace('_', ' ')->ucfirst() }}{{ $dispute->resolution === 'paid_out' ? '' : ' · '.$dispute->refund_percent.'% back' }}</span>
                <span class="font-semibold">{{ $dispute->reason->label() }}</span>
                <span class="text-stone-500">{{ $dispute->booking->tour->title }} · {{ $dispute->resolved_at->format('j M Y') }}</span>
            </a>
        @empty
            <p class="p-4 text-sm text-stone-500">Nothing yet.</p>
        @endforelse
    </div>
</x-layout>
